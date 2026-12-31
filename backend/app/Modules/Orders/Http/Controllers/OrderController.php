<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\CheckoutService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\StockMovement;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Commandes côté client : checkout, historique, suivi, annulation, reprise (CMD).
 */
class OrderController extends ApiController
{
    public function __construct(private CheckoutService $checkout) {}

    /**
     * POST /orders/checkout — tunnel de commande (adresse → créneau → paiement → confirmation).
     * Scinde le panier en une commande par boutique (CMD-02).
     */
    public function checkout(Request $request): JsonResponse
    {
        $data = $request->validate([
            // Adresse existante (compte) ou adresse invitée complète
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id', 'required_without:address_id'],
            'neighborhood_id' => ['nullable', 'integer', 'exists:neighborhoods,id'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'details' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'place_code' => ['nullable', 'string', 'max:30'],
            'position_confirmed' => ['sometimes', 'boolean'],
            'guest_phone' => ['nullable', 'string', 'max:20'],
            // Étapes 2 et 3 du tunnel
            'delivery_slot' => ['nullable', Rule::in(['morning', 'afternoon', 'evening', 'exact'])],
            'delivery_method' => ['sometimes', Rule::in(['standard', 'express'])],
            'payment_method' => ['required', Rule::in(['tmoney', 'flooz', 'card', 'cash_on_delivery'])],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'source' => ['sometimes', Rule::in(['app', 'web', 'whatsapp'])],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        if (! $request->user() && empty($data['guest_phone'])) {
            return $this->error('guest_phone_required', 'Le numéro de téléphone est requis pour une commande invitée.', 422);
        }

        $cartQuery = Cart::where('status', 'active');
        if ($request->user()) {
            $cartQuery->where('user_id', $request->user()->id);
        } else {
            $cartQuery->whereNull('user_id')
                ->where('guest_token', $request->header('X-Guest-Token') ?? $request->input('guest_token'));
        }
        $cart = $cartQuery->first();

        abort_unless($cart, 422, 'Panier introuvable.');

        $orders = $this->checkout->checkout($request->user(), $cart, $data);

        // Paiement prépayé : initiation mobile money / carte par commande (PAI-01).
        // `manual` (sandbox) confirme immédiatement ; les providers réels
        // restent `pending` jusqu'au webhook.
        $payments = app(PaymentService::class);
        $phone = $request->user()?->phone ?? ($data['guest_phone'] ?? null);
        $initiated = $orders->map(function (Order $order) use ($payments, $phone) {
            if (! in_array($order->payment_method, ['tmoney', 'flooz', 'card'], true)) {
                return null;
            }
            $provider = $order->payment_method === 'card' ? 'card' : $order->payment_method;
            $payment = $payments->initiateForOrder($order, $provider, $phone);

            return [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'reference' => $payment->reference,
                'provider' => $payment->provider,
                'status' => $payment->status,
                'amount_xof' => $payment->amount_xof,
            ];
        })->filter()->values();

        return $this->created([
            'orders' => $orders->map(fn (Order $o) => $this->orderPayload($o)),
            'orders_count' => $orders->count(),
            'payments' => $initiated,
        ]);
    }

    /** GET /orders — historique des commandes du client. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'string', 'max:25'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $orders = Order::where('user_id', $request->user()->id)
            ->with(['shop:id,name,slug', 'items.product:id,title'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate((int) ($data['per_page'] ?? 15));

        return $this->ok($orders->through(fn (Order $o) => $this->orderPayload($o)));
    }

    /** GET /orders/{order} — détail + statut + historique. */
    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        $order->load([
            'shop:id,name,slug,phone,whatsapp', 'items.variant', 'items.product:id,title',
            'statusHistories.actor:id,name', 'address.city', 'address.neighborhood',
        ]);

        return $this->ok($this->orderPayload($order, detailed: true));
    }

    /** POST /orders/{order}/cancel — annulation avant récupération (CMD-07). */
    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        if (! $order->isCancellableByClient()) {
            return $this->error('not_cancellable', 'Cette commande ne peut plus être annulée.', 422);
        }

        DB::transaction(function () use ($order, $request, $data) {
            // Si la boutique avait déjà décrémenté le stock (confirmée), on le restaure.
            if ($order->status !== Order::STATUS_PENDING_MERCHANT) {
                $this->restock($order, $request->user()?->id);
            }

            $from = $order->status;
            $order->update(['status' => Order::STATUS_CANCELLED]);
            $order->statusHistories()->create([
                'from_status' => $from,
                'to_status' => Order::STATUS_CANCELLED,
                'actor_id' => $request->user()?->id,
                'actor_type' => 'client',
                'note' => $data['reason'] ?? 'Annulation par le client',
            ]);
        });

        return $this->ok($this->orderPayload($order->fresh(['items', 'shop:id,name,slug'])));
    }

    /** POST /orders/{order}/reorder — remettre les articles au panier (CMD-10). */
    public function reorder(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        $cart = Cart::firstOrCreate(
            ['user_id' => $request->user()->id, 'status' => 'active'],
            ['status' => 'active']
        );

        $added = 0;
        $skipped = [];
        foreach ($order->items as $item) {
            $product = $item->product;
            if (! $product || $product->status !== Product::STATUS_PUBLISHED) {
                $skipped[] = $item->title;

                continue;
            }
            $available = $item->variant_id
                ? (int) ($item->variant?->stock ?? 0)
                : (int) $product->stock;
            $qty = min($item->quantity, $available);
            if ($qty <= 0) {
                $skipped[] = $item->title;

                continue;
            }
            $cart->items()->updateOrCreate(
                [
                    'product_id' => $item->product_id,
                    'variant_id' => $item->variant_id,
                ],
                [
                    'shop_id' => $order->shop_id,
                    'quantity' => $qty,
                    'unit_price_xof' => $item->unit_price_xof,
                ]
            );
            $added++;
        }

        return $this->ok(['added' => $added, 'skipped' => $skipped]);
    }

    /** GET /orders/{order}/receipt — reçu de commande (données pour PDF côté client). */
    public function receipt(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        $order->load(['shop:id,name,slug,phone', 'items.variant', 'items.product:id,title', 'address.city', 'address.neighborhood']);

        return $this->ok([
            'order_number' => $order->order_number,
            'issued_at' => now()->toIso8601String(),
            'shop' => $order->shop,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'delivery_slot' => $order->delivery_slot,
            'delivery_method' => $order->delivery_method,
            'address' => $order->delivery_address_snapshot,
            'items' => $order->items->map(fn ($i) => [
                'title' => $i->title,
                'variant' => $i->variant_snapshot['name'] ?? null,
                'quantity' => $i->quantity,
                'unit_price_xof' => $i->unit_price_xof,
                'total_xof' => $i->total_xof,
            ]),
            'subtotal_xof' => $order->subtotal_xof,
            'delivery_fee_xof' => $order->delivery_fee_xof,
            'discount_xof' => $order->discount_xof,
            'total_xof' => $order->total_xof,
            'currency' => $order->currency,
        ]);
    }

    // ------------------------------------------------------------------

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless(
            ($order->user_id && $order->user_id === $request->user()->id)
                || $request->user()->isAdmin(),
            403
        );
    }

    /** Restaure le stock décrémenté à la confirmation (annulation après confirm). */
    private function restock(Order $order, ?int $actorId): void
    {
        foreach ($order->items as $item) {
            if ($item->variant_id && $item->variant) {
                $item->variant->increment('stock', $item->quantity);
                $stockAfter = (int) $item->variant->fresh()->stock;
            } else {
                $product = $item->product;
                if ($product) {
                    $product->increment('stock', $item->quantity);
                    $stockAfter = (int) $product->fresh()->stock;
                } else {
                    continue;
                }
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

    private function orderPayload(Order $order, bool $detailed = false): array
    {
        $payload = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'subtotal_xof' => $order->subtotal_xof,
            'delivery_fee_xof' => $order->delivery_fee_xof,
            'discount_xof' => $order->discount_xof,
            'total_xof' => $order->total_xof,
            'delivery_slot' => $order->delivery_slot,
            'delivery_method' => $order->delivery_method,
            'merchant_confirm_deadline' => $order->merchant_confirm_deadline?->toIso8601String(),
            'created_at' => $order->created_at?->toIso8601String(),
            'shop' => $order->shop ? [
                'id' => $order->shop->id, 'name' => $order->shop->name, 'slug' => $order->shop->slug,
            ] : null,
            'items' => $order->items?->map(fn ($i) => [
                'id' => $i->id, 'title' => $i->title, 'quantity' => $i->quantity,
                'unit_price_xof' => $i->unit_price_xof, 'total_xof' => $i->total_xof,
            ])->values() ?? [],
        ];

        if ($detailed) {
            $payload['delivery_address'] = $order->delivery_address_snapshot;
            $payload['notes'] = $order->notes;
            $payload['source'] = $order->source;
            $payload['status_history'] = $order->statusHistories?->map(fn ($h) => [
                'from_status' => $h->from_status, 'to_status' => $h->to_status,
                'actor_type' => $h->actor_type, 'note' => $h->note,
                'created_at' => $h->created_at?->toIso8601String(),
            ])->values() ?? [];
        }

        return $payload;
    }
}
