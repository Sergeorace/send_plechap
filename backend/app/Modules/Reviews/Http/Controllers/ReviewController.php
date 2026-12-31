<?php

namespace App\Modules\Reviews\Http\Controllers;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Product;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Support\ShopAccess;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Avis et notes (EVA) : livraison 1-5 avec critères, avis article/boutique
 * en achat vérifié, réponse commerçant, badges, modération admin.
 */
class ReviewController extends ApiController
{
    /** POST /orders/{order}/reviews — noter une commande livrée (EVA-01/02/05). */
    public function storeForOrder(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->status === 'delivered', 422, 'La commande doit être livrée pour être notée.');

        $data = $request->validate([
            'delivery_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'delivery_criteria' => ['nullable', 'array'],
            'delivery_comment' => ['nullable', 'string', 'max:1000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'product_rating' => ['nullable', 'integer', 'min:1', 'max:5', 'required_with:product_id'],
            'product_comment' => ['nullable', 'string', 'max:1000'],
            'shop_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'shop_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $delivery = $order->delivery_id ? Delivery::find($order->delivery_id) : null;

        // Anti-doublon : une note livraison par (auteur, livraison).
        if ($delivery && Review::where('author_id', $request->user()->id)->where('delivery_id', $delivery->id)->exists()) {
            return $this->error('duplicate_review', 'Vous avez déjà noté cette livraison.', 422);
        }

        $reviews = DB::transaction(function () use ($request, $order, $delivery, $data) {
            $created = [];

            // Note livraison (toujours) — EVA-01, achat vérifié.
            if ($delivery) {
                $created[] = $this->create($request->user()->id, [
                    'order_id' => $order->id,
                    'delivery_id' => $delivery->id,
                    'courier_id' => $delivery->courier_id,
                    'rating' => $data['delivery_rating'],
                    'criteria' => $data['delivery_criteria'] ?? null,
                    'comment' => $data['delivery_comment'] ?? null,
                    'verified_purchase' => true,
                ]);
            }

            // Note article — achat vérifié (EVA-02).
            if (! empty($data['product_id'])) {
                abort_unless(
                    $order->items()->where('product_id', $data['product_id'])->exists(),
                    422, 'Ce produit ne fait pas partie de la commande.'
                );
                $created[] = $this->create($request->user()->id, [
                    'order_id' => $order->id,
                    'product_id' => $data['product_id'],
                    'rating' => $data['product_rating'],
                    'comment' => $data['product_comment'] ?? null,
                    'verified_purchase' => true,
                ]);
            }

            // Note boutique — achat vérifié (EVA-02).
            if (! empty($data['shop_rating'])) {
                $created[] = $this->create($request->user()->id, [
                    'order_id' => $order->id,
                    'shop_id' => $order->shop_id,
                    'rating' => $data['shop_rating'],
                    'comment' => $data['shop_comment'] ?? null,
                    'verified_purchase' => true,
                ]);
            }

            return $created;
        });

        return $this->created(['reviews' => collect($reviews)->map(fn (Review $r) => $this->payload($r))->values()]);
    }

    /** POST /reviews — livreur note client/boutique ou client note sans commande (EVA-05). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['nullable', 'integer', 'exists:orders,id', 'required_without:delivery_id'],
            'delivery_id' => ['nullable', 'integer', 'exists:deliveries,id'],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'criteria' => ['nullable', 'array'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = isset($data['order_id']) ? Order::findOrFail($data['order_id']) : null;
        $delivery = isset($data['delivery_id']) ? Delivery::findOrFail($data['delivery_id']) : null;
        $user = $request->user();

        // Autorisation : propriétaire de la commande, ou livreur de la livraison.
        $isClient = ($order && $order->user_id === $user->id) || ($delivery && $delivery->client_id === $user->id);
        $isCourier = $delivery && $delivery->courier?->user_id === $user->id;
        abort_unless($isClient || $isCourier || $user->isAdmin(), 403);

        // Un livreur notant doit viser la boutique de la course ou le client (via delivery).
        $shopId = $data['shop_id'] ?? $order?->shop_id ?? $delivery?->shop_id;
        if ($isCourier && ! $user->isAdmin() && ! $delivery) {
            return $this->error('invalid_review', 'Le livreur doit noter via une livraison.', 422);
        }

        $review = $this->create($user->id, [
            'order_id' => $order?->id,
            'delivery_id' => $delivery?->id,
            'shop_id' => $isClient ? null : $shopId,
            'rating' => $data['rating'],
            'criteria' => $data['criteria'] ?? null,
            'comment' => $data['comment'] ?? null,
            'verified_purchase' => $isClient && ($order?->status === 'delivered' || $delivery?->status === 'delivered'),
        ]);

        return $this->created($this->payload($review));
    }

    /** GET /reviews/mine — mes avis. */
    public function mine(Request $request): JsonResponse
    {
        $reviews = Review::where('author_id', $request->user()->id)
            ->with(['product:id,name', 'shop:id,name,slug', 'order:id,order_number'])
            ->latest()->paginate(20);

        return $this->ok($reviews->through(fn (Review $r) => $this->payload($r)));
    }

    /** GET /products/{product}/reviews — avis publics d'un article (EVA-02/03). */
    public function forProduct(Product $product): JsonResponse
    {
        $stats = $this->stats('product_id', $product->id);

        $reviews = Review::where('product_id', $product->id)->where('status', 'published')
            ->with('author:id,name')
            ->latest()->paginate(20);

        return $this->ok([
            'stats' => $stats,
            'badges' => $this->badges($stats),
            'reviews' => $reviews->through(fn (Review $r) => $this->payload($r)),
        ]);
    }

    /** GET /shops/{shop}/reviews — avis publics d'une boutique. */
    public function forShop(Shop $shop): JsonResponse
    {
        $stats = $this->stats('shop_id', $shop->id);

        $reviews = Review::where('shop_id', $shop->id)->where('status', 'published')
            ->with('author:id,name')
            ->latest()->paginate(20);

        return $this->ok([
            'stats' => $stats,
            'badges' => $this->badges($stats),
            'reviews' => $reviews->through(fn (Review $r) => $this->payload($r)),
        ]);
    }

    /** GET /couriers/{courier}/reviews — avis publics d'un livreur + badges (EVA-03). */
    public function forCourier(Courier $courier): JsonResponse
    {
        $stats = [
            'count' => Review::where('courier_id', $courier->id)->where('status', 'published')->count(),
            'average' => round((float) Review::where('courier_id', $courier->id)->where('status', 'published')->avg('rating'), 2),
        ];

        return $this->ok([
            'stats' => $stats,
            'badges' => $this->badges($stats, courier: true),
            'courier' => [
                'id' => $courier->id,
                'rating_average' => $courier->rating_average,
                'rating_count' => $courier->rating_count,
            ],
        ]);
    }

    /** POST /reviews/{review}/reply — réponse du commerçant (EVA-05). */
    public function reply(Request $request, Review $review): JsonResponse
    {
        abort_unless($review->shop_id, 422, 'Seul un avis boutique peut recevoir une réponse.');
        $shop = Shop::findOrFail($review->shop_id);
        ShopAccess::authorize($request->user(), $shop, 'manage_settings');

        $data = $request->validate(['reply' => ['required', 'string', 'max:1000']]);

        $review->update([
            'merchant_reply' => $data['reply'],
            'merchant_replied_at' => now(),
        ]);

        return $this->ok($this->payload($review->fresh()));
    }

    /** GET /admin/reviews — file de modération (EVA-04). */
    public function adminIndex(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['published', 'hidden', 'reported'])],
        ]);

        $reviews = Review::with(['author:id,name', 'shop:id,name', 'product:id,name'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(30);

        return $this->ok($reviews->through(fn (Review $r) => $this->payload($r)));
    }

    /** POST /admin/reviews/{review}/moderate — masquer / repasser / marquer abusif. */
    public function moderate(Request $request, Review $review): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['published', 'hidden', 'reported'])],
        ]);

        $review->update(['status' => $data['status']]);

        return $this->ok($this->payload($review->fresh()));
    }

    // ------------------------------------------------------------------

    private function create(int $authorId, array $attrs): Review
    {
        $review = new Review(array_merge($attrs, [
            'author_id' => $authorId,
            'verified_purchase' => $attrs['verified_purchase'] ?? false,
            'status' => 'published',
        ]));
        // Les colonnes NULL comptent comme distinctes dans l'unique : on tente
        // l'insertion et on renvoie l'existant en cas de doublon.
        try {
            $review->save();
        } catch (QueryException $e) {
            $existing = Review::where('author_id', $authorId)
                ->where('delivery_id', $attrs['delivery_id'] ?? null)
                ->where('product_id', $attrs['product_id'] ?? null)
                ->where('shop_id', $attrs['shop_id'] ?? null)
                ->where('courier_id', $attrs['courier_id'] ?? null)
                ->first();
            if ($existing) {
                return $existing;
            }
            throw $e;
        }

        $this->refreshCourierRating($review);

        return $review;
    }

    private function refreshCourierRating(Review $review): void
    {
        if (! $review->courier_id) {
            return;
        }

        $stats = Review::where('courier_id', $review->courier_id)->where('status', 'published')
            ->selectRaw('COUNT(*) as c, AVG(rating) as a')->first();

        Courier::whereKey($review->courier_id)->update([
            'rating_count' => (int) $stats->c,
            'rating_average' => round((float) $stats->a, 2),
        ]);
    }

    private function stats(string $column, int $id): array
    {
        $base = Review::where($column, $id)->where('status', 'published');

        return [
            'count' => (clone $base)->count(),
            'average' => round((float) (clone $base)->avg('rating'), 2),
        ];
    }

    /** Badges « livreur 5 étoiles », « boutique fiable » (EVA-03, moyenne glissante). */
    private function badges(array $stats, bool $courier = false): array
    {
        $badges = [];
        if (($stats['count'] ?? 0) >= 10 && ($stats['average'] ?? 0) >= 4.7) {
            $badges[] = $courier ? 'top_courier' : 'top_shop';
        }
        if (($stats['count'] ?? 0) >= 20 && ($stats['average'] ?? 0) >= 4.5) {
            $badges[] = $courier ? 'five_star_courier' : 'reliable_shop';
        }

        return $badges;
    }

    private function payload(Review $r): array
    {
        return [
            'id' => $r->id,
            'rating' => $r->rating,
            'criteria' => $r->criteria,
            'comment' => $r->comment,
            'merchant_reply' => $r->merchant_reply,
            'verified_purchase' => $r->verified_purchase,
            'status' => $r->status,
            'author' => $r->relationLoaded('author') ? ['id' => $r->author->id, 'name' => $r->author->name] : null,
            'product' => $r->relationLoaded('product') ? ['id' => $r->product->id, 'name' => $r->product->name] : null,
            'shop' => $r->relationLoaded('shop') ? ['id' => $r->shop->id, 'name' => $r->shop->name] : null,
            'order_number' => $r->relationLoaded('order') ? $r->order->order_number : null,
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }
}
