<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Deliveries\Services\AttributionService;
use App\Modules\Deliveries\Services\DeliveryService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\StockMovement;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Support\ShopAccess;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Commandes côté commerçant : file, confirmation, rejet, avancement, saisie manuelle (CMD-06/07/08).
 */
class MerchantOrderController extends ApiController
{
    public function __construct(
        private DeliveryService $deliveries,
        private AttributionService $attribution,
    ) {}

    /** GET /merchant/shops/{shop}/orders — file des commandes de la boutique. */
    public function index(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'orders.view');

        $data = $request->validate([
            'status' => ['sometimes', 'string', 'max:25'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $orders = $shop->orders()
            ->with(['user:id,name,phone', 'items.product:id,title'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate((int) ($data['per_page'] ?? 20));

        return $this->ok($orders->through(fn (Order $o) => $this->summary($o)));
    }

    /** GET /merchant/orders/{order} — détail commande. */
    public function show(Request $request, Order $order): JsonResponse
    {
        ShopAccess::authorize($request->user(), $order->shop, 'orders.view');

        $order->load(['user:id,name,phone', 'items.variant', 'items.product:id,title', 'statusHistories.actor:id,name', 'address.city', 'address.neighborhood']);

        return $this->ok($this->detail($order));
    }

    /** POST /merchant/orders/{order}/confirm — confirmation dans le délai (CMD-06). */
    public function confirm(Request $request, Order $order): JsonResponse
    {
        ShopAccess::authorize($request->user(), $order->shop, 'orders.manage');

        if ($order->status !== Order::STATUS_PENDING_MERCHANT) {
            return $this->error('invalid_transition', 'Seule une commande en attente peut être confirmée.', 422);
        }

        DB::transaction(function () use ($order, $request) {
            $this->decrementStock($order, $request->user()->id);
            $order->update([
                'status' => Order::STATUS_CONFIRMED,
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
                'merchant_confirm_deadline' => null,
            ]);
            $this->history($order, Order::STATUS_PENDING_MERCHANT, Order::STATUS_CONFIRMED, $request->user(), 'merchant');
        });

        $this->createDeliveryFor($order->fresh());

        // Confirmation client + alerte commerçant (COM-03).
        if ($order->user_id) {
            app(NotificationService::class)
                ->notify($order->user_id, 'order_confirmed', [
                    'order_number' => $order->order_number,
                    'shop_name' => $order->shop?->name,
                ]);
        }

        return $this->ok($this->detail($order->fresh(['items', 'user:id,name,phone', 'shop:id,name,slug'])));
    }

    /** POST /merchant/orders/{order}/reject — refus (annulation + remboursement phase paiements). */
    public function reject(Request $request, Order $order): JsonResponse
    {
        ShopAccess::authorize($request->user(), $order->shop, 'orders.manage');

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        if (! in_array($order->status, [Order::STATUS_PENDING_MERCHANT, Order::STATUS_CONFIRMED], true)) {
            return $this->error('invalid_transition', 'Cette commande ne peut plus être refusée.', 422);
        }

        DB::transaction(function () use ($order, $request, $data) {
            if ($order->status === Order::STATUS_CONFIRMED) {
                $this->restock($order, $request->user()->id);
            }
            $from = $order->status;
            $order->update(['status' => Order::STATUS_REJECTED]);
            $this->history($order, $from, Order::STATUS_REJECTED, $request->user(), 'merchant', $data['reason'] ?? null);
        });

        return $this->ok($this->detail($order->fresh(['items', 'user:id,name,phone', 'shop:id,name,slug'])));
    }

    /** POST /merchant/orders/{order}/status — avancement préparation → prête. */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        ShopAccess::authorize($request->user(), $order->shop, 'orders.manage');

        $data = $request->validate([
            'status' => ['required', Rule::in([
                Order::STATUS_PREPARING, Order::STATUS_READY, Order::STATUS_CANCELLED,
            ])],
        ]);

        $allowed = [
            Order::STATUS_CONFIRMED => [Order::STATUS_PREPARING, Order::STATUS_CANCELLED],
            Order::STATUS_PREPARING => [Order::STATUS_READY, Order::STATUS_CANCELLED],
            Order::STATUS_READY => [Order::STATUS_CANCELLED],
        ];

        if (! in_array($data['status'], $allowed[$order->status] ?? [], true)) {
            return $this->error('invalid_transition', "Transition {$order->status} → {$data['status']} impossible.", 422);
        }

        DB::transaction(function () use ($order, $request, $data) {
            if ($data['status'] === Order::STATUS_CANCELLED) {
                $this->restock($order, $request->user()->id);
            }
            $from = $order->status;
            $order->update(['status' => $data['status']]);
            $this->history($order, $from, $data['status'], $request->user(), 'merchant');
        });

        return $this->ok($this->detail($order->fresh(['items', 'user:id,name,phone', 'shop:id,name,slug'])));
    }

    /**
     * POST /merchant/shops/{shop}/orders/manual — commande manuelle WhatsApp (CMD-08).
     * Saisie rapide : directement confirmée, stock décrémenté.
     */
    public function storeManual(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'orders.manual_create');

        $data = $request->validate([
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'delivery_address' => ['nullable', 'array'],
            'delivery_address.landmark' => ['nullable', 'string', 'max:150'],
            'delivery_address.details' => ['nullable', 'string', 'max:1000'],
            'delivery_address.latitude' => ['nullable', 'numeric'],
            'delivery_address.longitude' => ['nullable', 'numeric'],
            'payment_method' => ['sometimes', Rule::in(['tmoney', 'flooz', 'card', 'cash_on_delivery', 'paid_offline'])],
            'delivery_slot' => ['nullable', Rule::in(['morning', 'afternoon', 'evening', 'exact'])],
            'delivery_method' => ['sometimes', Rule::in(['standard', 'express'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = DB::transaction(function () use ($shop, $data, $request) {
            // Résolution prix + stock.
            $lines = collect();
            $subtotal = 0;
            foreach ($data['items'] as $line) {
                $product = $shop->products()->with('variants')->findOrFail($line['product_id']);
                $variant = ! empty($line['variant_id'])
                    ? $product->variants->firstWhere('id', $line['variant_id'])
                    : null;
                $available = $variant ? (int) $variant->stock : (int) $product->stock;
                if ($available < $line['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuffisant pour « {$product->title} ».",
                    ]);
                }
                $price = $variant?->price_xof ?? $product->price_xof;
                $subtotal += $price * $line['quantity'];
                $lines->push(['product' => $product, 'variant' => $variant, 'qty' => $line['quantity'], 'price' => $price]);
            }

            $order = Order::create([
                'order_number' => 'TMP-'.Str::uuid(),
                'user_id' => null,
                'guest_phone' => $data['customer_phone'],
                'shop_id' => $shop->id,
                'status' => Order::STATUS_CONFIRMED,
                'payment_method' => $data['payment_method'] ?? 'cash_on_delivery',
                'payment_status' => ($data['payment_method'] ?? 'cash_on_delivery') === 'paid_offline' ? 'paid' : 'unpaid',
                'subtotal_xof' => $subtotal,
                'delivery_fee_xof' => 0,
                'discount_xof' => 0,
                'total_xof' => $subtotal,
                'delivery_slot' => $data['delivery_slot'] ?? null,
                'delivery_method' => $data['delivery_method'] ?? 'standard',
                'delivery_fee_payer' => 'customer',
                'delivery_address_snapshot' => $data['delivery_address'] ?? null,
                'notes' => $data['notes'] ?? null,
                'source' => 'manual',
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
            ]);
            $order->update(['order_number' => sprintf('PC-%s-%06d', now()->format('Y'), $order->id)]);

            foreach ($lines as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'variant_id' => $line['variant']?->id,
                    'title' => $line['product']->title.($line['variant'] ? ' — '.$line['variant']->name : ''),
                    'variant_snapshot' => $line['variant'] ? [
                        'id' => $line['variant']->id, 'name' => $line['variant']->name,
                        'attributes' => $line['variant']->attributes,
                    ] : null,
                    'quantity' => $line['qty'],
                    'unit_price_xof' => $line['price'],
                    'total_xof' => $line['price'] * $line['qty'],
                ]);
            }

            $this->decrementStock($order, $request->user()->id);
            $this->history($order, null, Order::STATUS_CONFIRMED, $request->user(), 'merchant', 'Commande manuelle');

            return $order;
        });

        $this->createDeliveryFor($order->fresh());

        return $this->created($this->detail($order->fresh(['items', 'shop:id,name,slug'])));
    }

    // ------------------------------------------------------------------

    /**
     * Crée la livraison de la commande confirmée puis lance l'attribution
     * automatique (LIV-01/04). Sans livreur éligible, la livraison passe en
     * `failed` — réattribuable plus tard par la boutique.
     */
    private function createDeliveryFor(Order $order): void
    {
        if ($order->delivery_id || ! $order->shop) {
            return;
        }

        $delivery = $this->deliveries->createForOrder($order);
        $order->update(['delivery_id' => $delivery->id]);
        $this->attribution->offer($delivery);
    }

    /** Décrémente le stock à la confirmation (ART-03) avec mouvements tracés. */
    private function decrementStock(Order $order, int $actorId): void
    {
        foreach ($order->items()->with('variant', 'product')->get() as $item) {
            if ($item->variant_id && $item->variant) {
                $item->variant->decrement('stock', $item->quantity);
                $stockAfter = (int) $item->variant->fresh()->stock;
            } elseif ($item->product) {
                $item->product->decrement('stock', $item->quantity);
                $stockAfter = (int) $item->product->fresh()->stock;

                // Épuisé automatique.
                if ($stockAfter <= 0 && $item->product->status === Product::STATUS_PUBLISHED) {
                    $item->product->update(['status' => Product::STATUS_SOLD_OUT]);
                }
            } else {
                continue;
            }

            StockMovement::create([
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'shop_id' => $order->shop_id,
                'user_id' => $actorId,
                'type' => StockMovement::TYPE_SALE,
                'quantity' => -$item->quantity,
                'stock_after' => $stockAfter,
                'reason' => 'Vente commande '.$order->order_number,
                'reference_type' => 'order',
                'reference_id' => $order->id,
            ]);

            // Alerte stock bas au franchissement du seuil (COM-03).
            $previous = $stockAfter + $item->quantity;
            if ($previous > 5 && $stockAfter <= 5 && $order->shop?->owner_id) {
                app(\App\Modules\Notifications\Services\NotificationService::class)
                    ->notify($order->shop->owner_id, 'low_stock', [
                        'product_name' => $item->title,
                        'stock' => $stockAfter,
                        'shop_name' => $order->shop->name,
                    ]);
            }
        }
    }

    private function restock(Order $order, int $actorId): void
    {
        foreach ($order->items()->with('variant', 'product')->get() as $item) {
            if ($item->variant_id && $item->variant) {
                $item->variant->increment('stock', $item->quantity);
                $stockAfter = (int) $item->variant->fresh()->stock;
            } elseif ($item->product) {
                $item->product->increment('stock', $item->quantity);
                $stockAfter = (int) $item->product->fresh()->stock;
            } else {
                continue;
            }
            StockMovement::create([
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'shop_id' => $order->shop_id,
                'user_id' => $actorId,
                'type' => StockMovement::TYPE_CANCELLATION,
                'quantity' => $item->quantity,
                'stock_after' => $stockAfter,
                'reason' => 'Annulation commande '.$order->order_number,
                'reference_type' => 'order',
                'reference_id' => $order->id,
            ]);
        }
    }

    private function history(Order $order, ?string $from, string $to, $actor, string $actorType, ?string $note = null): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_id' => $actor->id ?? null,
            'actor_type' => $actorType,
            'note' => $note,
        ]);
    }

    private function summary(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'customer' => $order->user?->name ?? $order->guest_phone,
            'items_count' => $order->items->sum('quantity'),
            'total_xof' => $order->total_xof,
            'payment_method' => $order->payment_method,
            'source' => $order->source,
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    private function detail(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'customer' => $order->user ? [
                'id' => $order->user->id, 'name' => $order->user->name, 'phone' => $order->user->phone,
            ] : ['name' => null, 'phone' => $order->guest_phone],
            'items' => $order->items->map(fn (OrderItem $i) => [
                'id' => $i->id, 'title' => $i->title, 'quantity' => $i->quantity,
                'unit_price_xof' => $i->unit_price_xof, 'total_xof' => $i->total_xof,
                'variant' => $i->variant_snapshot,
            ]),
            'subtotal_xof' => $order->subtotal_xof,
            'delivery_fee_xof' => $order->delivery_fee_xof,
            'discount_xof' => $order->discount_xof,
            'total_xof' => $order->total_xof,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'delivery_slot' => $order->delivery_slot,
            'delivery_method' => $order->delivery_method,
            'delivery_address' => $order->delivery_address_snapshot,
            'notes' => $order->notes,
            'source' => $order->source,
            'merchant_confirm_deadline' => $order->merchant_confirm_deadline?->toIso8601String(),
            'confirmed_at' => $order->confirmed_at?->toIso8601String(),
            'status_history' => $order->statusHistories?->map(fn (OrderStatusHistory $h) => [
                'from_status' => $h->from_status, 'to_status' => $h->to_status,
                'actor_type' => $h->actor_type, 'note' => $h->note,
                'created_at' => $h->created_at?->toIso8601String(),
            ])->values() ?? [],
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
