<?php

namespace App\Modules\Orders\Http\Controllers;

use App\Modules\Orders\Models\Cart;
use App\Modules\Orders\Models\CartItem;
use App\Modules\Orders\Services\DeliveryFeeService;
use App\Modules\Products\Models\Product;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Panier persistant compte ou invité (CMD-01) avec regroupement par boutique (CMD-02).
 */
class CartController extends ApiController
{
    public function __construct(private DeliveryFeeService $fees) {}

    /** GET /cart — contenu du panier groupé par boutique avec aperçu des frais. */
    public function show(Request $request): JsonResponse
    {
        $cart = $this->cartFor($request, create: false);
        if (! $cart) {
            return $this->ok(['items' => [], 'groups' => [], 'total_xof' => 0]);
        }

        $cart->load(['items.product.photos', 'items.product.variants', 'items.variant', 'items.shop.settings']);

        return $this->ok($this->payload($cart));
    }

    /** POST /cart/items — ajout d'article avec vérification du stock (CMD-01). */
    public function addItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $product = Product::with(['variants', 'shop'])->findOrFail($data['product_id']);
        abort_unless(
            $product->status === Product::STATUS_PUBLISHED && $product->shop?->isPubliclyVisible(),
            422, 'Cet article n\'est pas disponible à la commande.'
        );

        $variant = null;
        if ($product->hasVariants()) {
            abort_unless(! empty($data['variant_id']), 422, 'Veuillez choisir une variante.');
            $variant = $product->variants()->where('is_active', true)->findOrFail($data['variant_id']);
            $available = (int) $variant->stock;
        } else {
            abort_unless(empty($data['variant_id']), 422, 'Cet article n\'a pas de variantes.');
            $available = (int) $product->stock;
        }

        $cart = $this->cartFor($request);

        $item = $cart->items()
            ->where('product_id', $product->id)
            ->where('variant_id', $data['variant_id'] ?? null)
            ->first();

        $newQty = ($item?->quantity ?? 0) + $data['quantity'];
        if ($newQty > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Stock insuffisant : {$available} disponible(s), {$newQty} demandés.",
            ]);
        }

        $unitPrice = $variant?->effectivePriceXof() ?? $product->effectivePriceXof();

        if ($item) {
            $item->update(['quantity' => $newQty, 'unit_price_xof' => $unitPrice]);
        } else {
            $item = $cart->items()->create([
                'shop_id' => $product->shop_id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'quantity' => $data['quantity'],
                'unit_price_xof' => $unitPrice,
            ]);
        }

        return $this->ok($this->payload($cart->fresh(['items.product.photos', 'items.product.variants', 'items.variant', 'items.shop'])));
    }

    /** PATCH /cart/items/{item} — modifier la quantité. */
    public function updateItem(Request $request, CartItem $item): JsonResponse
    {
        $cart = $this->cartFor($request);
        abort_unless($item->cart_id === $cart->id, 404);

        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:999']]);

        $available = $this->availableStock($item);
        if ($data['quantity'] > $available) {
            throw ValidationException::withMessages([
                'quantity' => "Stock insuffisant : {$available} disponible(s).",
            ]);
        }

        $item->update(['quantity' => $data['quantity']]);

        return $this->ok($this->payload($cart->fresh(['items.product.photos', 'items.product.variants', 'items.variant', 'items.shop'])));
    }

    /** DELETE /cart/items/{item} — retirer une ligne. */
    public function removeItem(Request $request, CartItem $item): JsonResponse
    {
        $cart = $this->cartFor($request);
        abort_unless($item->cart_id === $cart->id, 404);

        $item->delete();

        return $this->ok($this->payload($cart->fresh(['items.product.photos', 'items.product.variants', 'items.variant', 'items.shop'])));
    }

    /** DELETE /cart — vider le panier. */
    public function clear(Request $request): JsonResponse
    {
        $cart = $this->cartFor($request, create: false);
        $cart?->items()->delete();

        return $this->ok(['cleared' => true]);
    }

    // ------------------------------------------------------------------

    /**
     * Résout le panier : utilisateur connecté ou invité via X-Guest-Token.
     * Un même invité conserve son panier tant que le jeton est presented.
     */
    private function cartFor(Request $request, bool $create = true): ?Cart
    {
        $user = $request->user();
        if ($user) {
            return Cart::firstOrCreate(
                ['user_id' => $user->id, 'status' => 'active'],
                ['status' => 'active']
            );
        }

        $token = $request->header('X-Guest-Token') ?? $request->input('guest_token');
        abort_unless($token || ! $create, 422, 'Jeton invité requis (X-Guest-Token).');
        if (! $token) {
            return null;
        }

        return Cart::firstOrCreate(
            ['guest_token' => $token, 'status' => 'active'],
            ['status' => 'active']
        );
    }

    private function availableStock(CartItem $item): int
    {
        $product = $item->product()->with('variants')->first();
        if (! $product) {
            return 0;
        }
        if ($item->variant_id) {
            return (int) $product->variants->firstWhere('id', $item->variant_id)?->stock ?? 0;
        }

        return $product->hasVariants() ? $product->availableStock() : (int) $product->stock;
    }

    private function payload(Cart $cart): array
    {
        $groups = $cart->items->groupBy('shop_id')->map(function ($items, $shopId) {
            $shop = $items->first()->shop;
            $subtotal = $items->sum(fn ($i) => $i->unit_price_xof * $i->quantity);

            return [
                'shop' => $shop ? [
                    'id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug,
                    'is_verified' => $shop->is_verified,
                ] : null,
                'items' => $items->map(fn ($i) => [
                    'id' => $i->id,
                    'product_id' => $i->product_id,
                    'variant_id' => $i->variant_id,
                    'title' => $i->product?->title,
                    'variant' => $i->variant ? [
                        'id' => $i->variant->id, 'name' => $i->variant->name,
                        'attributes' => $i->variant->attributes,
                    ] : null,
                    'photo' => $i->product?->primaryPhoto()?->path,
                    'quantity' => $i->quantity,
                    'unit_price_xof' => $i->unit_price_xof,
                    'total_xof' => $i->unit_price_xof * $i->quantity,
                    'available_stock' => $this->availableStock($i),
                ])->values(),
                'subtotal_xof' => $subtotal,
            ];
        })->values();

        return [
            'cart_id' => $cart->id,
            'guest' => $cart->user_id === null,
            'groups' => $groups,
            'items_count' => $cart->items->sum('quantity'),
            'total_xof' => $cart->items->sum(fn ($i) => $i->unit_price_xof * $i->quantity),
        ];
    }
}
