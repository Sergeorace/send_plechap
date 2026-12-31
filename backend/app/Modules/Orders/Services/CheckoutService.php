<?php

namespace App\Modules\Orders\Services;

use App\Models\User;
use App\Modules\Addresses\Models\Address;
use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\CartItem;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\PromoCode;
use App\Modules\Shops\Models\Shop;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Tunnel de commande : scinde le panier en une commande par boutique (CMD-02/03).
 */
class CheckoutService
{
    public function __construct(private DeliveryFeeService $fees) {}

    /**
     * @param  array{address_id?: ?int, guest_phone?: ?string, payment_method: string,
     *               delivery_slot?: ?string, delivery_method?: string, promo_code?: ?string,
     *               notes?: ?string, source?: string, idempotency_key?: ?string}  $data
     * @return Collection<int, Order>
     */
    public function checkout(?User $user, Cart $cart, array $data): Collection
    {
        // Idempotence : une clé déjà utilisée renvoie les commandes existantes.
        if (! empty($data['idempotency_key'])) {
            $existing = Order::where('idempotency_key', $data['idempotency_key'])->get();
            if ($existing->isNotEmpty()) {
                return $existing;
            }
        }

        $cart->load(['items.product.variants', 'items.variant', 'items.shop.settings']);
        $items = $cart->items;

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Le panier est vide.']);
        }

        // ADR-04 : adresse complète et position confirmée exigée.
        $address = $this->resolveAddress($user, $data);
        if (! $address->isComplete()) {
            throw ValidationException::withMessages([
                'address_id' => 'Adresse incomplète : ville, quartier et position confirmée requis.',
            ]);
        }

        // Revérification du stock et de la disponibilité à la commande.
        $this->assertStockAvailable($items);

        $method = $data['delivery_method'] ?? 'standard';
        $paymentMethod = $data['payment_method'] ?? 'cash_on_delivery';
        $deadline = now()->addMinutes((int) config('plechap.merchant.confirm_timeout_minutes', 30));

        return DB::transaction(function () use ($user, $cart, $items, $address, $data, $method, $paymentMethod, $deadline) {
            $orders = collect();

            foreach ($items->groupBy('shop_id') as $shopItems) {
                $shop = $shopItems->first()->shop;
                abort_unless($shop?->isPubliclyVisible(), 422, 'Une boutique du panier est indisponible.');

                $subtotal = $shopItems->sum(fn ($i) => $i->unit_price_xof * $i->quantity);
                $quote = $this->fees->quote($address, $shop, $method, $subtotal);

                $discount = $this->promoDiscount($data['promo_code'] ?? null, $shop, $subtotal);
                $deliveryFee = $quote['fee_xof'];
                // Le client paie les frais sauf si la boutique les assume.
                $customerFee = $quote['fee_payer'] === 'merchant' ? 0 : $deliveryFee;
                $total = max(0, $subtotal - $discount + $customerFee);

                $order = Order::create([
                    'order_number' => 'TMP-'.Str::uuid(),
                    'user_id' => $user?->id,
                    'guest_phone' => $user ? null : ($data['guest_phone'] ?? null),
                    'shop_id' => $shop->id,
                    'address_id' => $address->id,
                    'delivery_address_snapshot' => $this->addressSnapshot($address),
                    'status' => Order::STATUS_PENDING_MERCHANT,
                    'payment_method' => $paymentMethod,
                    'payment_status' => $paymentMethod === 'cash_on_delivery' ? 'unpaid' : 'pending',
                    'subtotal_xof' => $subtotal,
                    'delivery_fee_xof' => $deliveryFee,
                    'discount_xof' => $discount,
                    'total_xof' => $total,
                    'delivery_slot' => $data['delivery_slot'] ?? null,
                    'delivery_method' => $method,
                    'delivery_fee_payer' => $quote['fee_payer'],
                    'promo_code' => $discount > 0 ? ($data['promo_code'] ?? null) : null,
                    'notes' => $data['notes'] ?? null,
                    'source' => $data['source'] ?? 'app',
                    'idempotency_key' => $data['idempotency_key'] ?? null,
                    'merchant_confirm_deadline' => $deadline,
                ]);

                $order->update(['order_number' => sprintf('PC-%s-%06d', now()->format('Y'), $order->id)]);

                foreach ($shopItems as $item) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $item->product_id,
                        'variant_id' => $item->variant_id,
                        'title' => $item->product?->title ?? 'Article',
                        'variant_snapshot' => $item->variant ? [
                            'id' => $item->variant->id,
                            'name' => $item->variant->name,
                            'attributes' => $item->variant->attributes,
                        ] : null,
                        'quantity' => $item->quantity,
                        'unit_price_xof' => $item->unit_price_xof,
                        'total_xof' => $item->unit_price_xof * $item->quantity,
                    ]);
                }

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => null,
                    'to_status' => Order::STATUS_PENDING_MERCHANT,
                    'actor_type' => 'system',
                    'note' => 'Commande créée',
                ]);

                // Alerte commerçant : nouvelle commande (COM-03).
                if ($shop->owner_id) {
                    app(\App\Modules\Notifications\Services\NotificationService::class)
                        ->notify($shop->owner_id, 'new_order', [
                            'order_number' => $order->order_number,
                            'shop_name' => $shop->name,
                            'total_xof' => $order->total_xof,
                        ]);
                }

                $orders->push($order);
            }

            // Le panier est vidé après commande réussie.
            $cart->items()->delete();

            return (new \Illuminate\Database\Eloquent\Collection($orders->all()))
                ->load(['items', 'shop:id,name,slug', 'items.variant']);
        });
    }

    private function resolveAddress(?User $user, array $data): Address
    {
        if (! empty($data['address_id'])) {
            $address = Address::findOrFail($data['address_id']);
            abort_unless($user && ($address->user_id === $user->id || $user->isAdmin()), 403);

            return $address;
        }

        // Adresse invitée : créée à la volée sans compte.
        if (empty($data['city_id'])) {
            throw ValidationException::withMessages([
                'city_id' => 'La ville de livraison est requise.',
            ]);
        }

        return Address::create([
            'user_id' => $user?->id,
            'label' => 'other',
            'city_id' => $data['city_id'] ?? null,
            'neighborhood_id' => $data['neighborhood_id'] ?? null,
            'landmark' => $data['landmark'] ?? null,
            'details' => $data['details'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'place_code' => $data['place_code'] ?? null,
            'position_confirmed' => (bool) ($data['position_confirmed'] ?? false),
        ]);
    }

    /** @param  Collection<int, CartItem>  $items */
    private function assertStockAvailable(Collection $items): void
    {
        $errors = [];
        foreach ($items as $item) {
            $product = $item->product;
            if (! $product || $product->status !== Product::STATUS_PUBLISHED) {
                $errors[] = "L'article #{$item->product_id} n'est plus disponible.";

                continue;
            }
            $available = $item->variant_id
                ? (int) ($item->variant?->stock ?? 0)
                : ($product->hasVariants() ? $product->availableStock() : (int) $product->stock);
            if ($available < $item->quantity) {
                $errors[] = "Stock insuffisant pour « {$product->title} » (reste {$available}).";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages(['stock' => $errors]);
        }
    }

    private function promoDiscount(?string $code, Shop $shop, int $subtotal): int
    {
        if (! $code) {
            return 0;
        }

        $promo = PromoCode::where('code', strtoupper($code))
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('shop_id')->orWhere('shop_id', $shop->id))
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'))
            ->first();

        if (! $promo || ($promo->min_order_xof && $subtotal < $promo->min_order_xof)) {
            return 0;
        }

        $discount = $promo->discount_type === 'percent'
            ? (int) round($subtotal * $promo->discount_value / 100)
            : (int) $promo->discount_value;

        $promo->increment('used_count');

        return min($discount, $subtotal);
    }

    private function addressSnapshot(Address $address): array
    {
        return [
            'address_id' => $address->id,
            'label' => $address->label,
            'city' => $address->city?->name,
            'neighborhood' => $address->neighborhood?->name,
            'landmark' => $address->landmark,
            'details' => $address->details,
            'latitude' => $address->latitude,
            'longitude' => $address->longitude,
            'place_code' => $address->place_code,
        ];
    }
}
