<?php

namespace App\Modules\Products\Http\Controllers;

use App\Modules\Products\Http\Resources\ProductResource;
use App\Modules\Products\Models\Product;
use App\Modules\Products\Models\ProductPhoto;
use App\Modules\Products\Models\ProductVariant;
use App\Modules\Products\Models\StockMovement;
use App\Modules\Products\Models\Tag;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Support\ShopAccess;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Espace commerçant : gestion du catalogue (ART-01 à ART-10).
 */
class MerchantProductController extends ApiController
{
    private const MAX_PHOTOS = 8;

    /** GET /merchant/shops/{shop}/products — articles de la boutique. */
    public function index(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $data = $request->validate([
            'status' => ['sometimes', Rule::in([
                Product::STATUS_DRAFT, Product::STATUS_PUBLISHED,
                Product::STATUS_HIDDEN, Product::STATUS_SOLD_OUT, Product::STATUS_ARCHIVED,
            ])],
            'q' => ['sometimes', 'string', 'max:120'],
            'category_id' => ['sometimes', 'integer'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $shop->products()
            ->with(['photos', 'category', 'variants'])
            ->withCount('variants');

        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (! empty($data['q'])) {
            $term = '%'.str_replace(['%', '_'], '', $data['q']).'%';
            $query->whereRaw('LOWER(title) LIKE LOWER(?)', [$term]);
        }
        if (! empty($data['category_id'])) {
            $query->where('category_id', $data['category_id']);
        }

        return $this->ok(ProductResource::collection(
            $query->latest()->paginate((int) ($data['per_page'] ?? 20))
        ));
    }

    /** POST /merchant/shops/{shop}/products — création d'article (ART-01). */
    public function store(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'products.create');

        // Limite d'articles de l'offre d'abonnement (ABO-09) : au-delà,
        // création refusée — les articles excédentaires sont masqués, pas supprimés.
        $limits = app(SubscriptionService::class)
            ->limitsForShop($shop->id);
        $activeCount = $shop->products()->where('status', '!=', Product::STATUS_ARCHIVED)->count();
        abort_if($activeCount >= $limits['max_products'], 422,
            "Limite d'articles de l'offre ".($limits['plan'] ?? 'gratuite').' atteinte ('.$limits['max_products'].').');

        $data = $request->validate($this->productRules());
        $this->assertPublishAllowed($request, $shop, $data['status'] ?? Product::STATUS_DRAFT);

        $product = DB::transaction(function () use ($data, $shop, $request) {
            $product = Product::create([
                'shop_id' => $shop->id,
                'category_id' => $data['category_id'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'price_xof' => $data['price_xof'],
                'promo_price_xof' => $data['promo_price_xof'] ?? null,
                'promo_starts_at' => $data['promo_starts_at'] ?? null,
                'promo_ends_at' => $data['promo_ends_at'] ?? null,
                'condition' => $data['condition'] ?? 'new',
                'package_size' => $data['package_size'] ?? 'small',
                'status' => $data['status'] ?? Product::STATUS_DRAFT,
                'stock' => $data['stock'] ?? 0,
                'stock_alert_threshold' => $data['stock_alert_threshold'] ?? 5,
            ]);

            $this->syncVariants($product, $data['variants'] ?? []);
            $this->syncTags($product, $data['tags'] ?? []);
            $this->storePhotos($product, $request);

            if ($product->stock > 0) {
                $this->recordMovement($product, StockMovement::TYPE_ENTRY, $product->stock, 'stock_initial');
            }

            return $product;
        });

        return $this->created(new ProductResource(
            $product->load(['photos', 'category', 'variants', 'tags', 'shop'])
        ));
    }

    /** GET /merchant/products/{product} — fiche article côté commerçant. */
    public function show(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop);

        $product->load(['photos', 'category', 'variants', 'tags', 'shop']);

        return $this->ok(new ProductResource($product));
    }

    /** PATCH /merchant/products/{product} — modification (ART-01/08). */
    public function update(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.update');

        $data = $request->validate($this->productRules(partial: true));

        if (array_key_exists('status', $data)) {
            $this->assertPublishAllowed($request, $product->shop, $data['status']);
        }

        DB::transaction(function () use ($product, $data, $request) {
            $product->update(collect($data)->except(['variants', 'tags'])->all());
            $this->syncVariants($product, $data['variants'] ?? null);
            $this->syncTags($product, $data['tags'] ?? null);
            $this->storePhotos($product, $request);
        });

        return $this->ok(new ProductResource(
            $product->fresh(['photos', 'category', 'variants', 'tags', 'shop'])
        ));
    }

    /** DELETE /merchant/products/{product} — archivage puis suppression douce. */
    public function destroy(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.delete');

        $product->update(['status' => Product::STATUS_ARCHIVED]);
        $product->delete();

        return $this->ok(['deleted' => true]);
    }

    /** PATCH /merchant/products/{product}/status — transitions d'état (ART-04). */
    public function updateStatus(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([
                Product::STATUS_DRAFT, Product::STATUS_PUBLISHED,
                Product::STATUS_HIDDEN, Product::STATUS_ARCHIVED,
            ])],
        ]);

        $permission = $data['status'] === Product::STATUS_PUBLISHED ? 'products.publish' : 'products.update';
        ShopAccess::authorize($request->user(), $product->shop, $permission);

        $product->update(['status' => $data['status']]);

        return $this->ok(new ProductResource($product->fresh(['photos', 'category', 'shop'])));
    }

    /** POST /merchant/products/{product}/photos — ajout photo (max 8, ART-01). */
    public function storePhoto(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.update');

        $request->validate(['photo' => ['required', 'image', 'max:8192']]);

        if ($product->photos()->count() >= self::MAX_PHOTOS) {
            return $this->error('too_many_photos', 'Maximum 8 photos par article.', 422);
        }

        $isFirst = $product->photos()->count() === 0;
        $photo = ProductPhoto::create([
            'product_id' => $product->id,
            'path' => $request->file('photo')->store('products/'.$product->id, 'public'),
            'position' => $product->photos()->count(),
            'is_primary' => $isFirst,
        ]);

        return $this->created($photo->toArray());
    }

    /** DELETE /merchant/products/{product}/photos/{photo} */
    public function destroyPhoto(Request $request, Product $product, ProductPhoto $photo): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.update');
        abort_unless($photo->product_id === $product->id, 404);

        $wasPrimary = $photo->is_primary;
        $photo->delete();

        if ($wasPrimary) {
            $next = $product->photos()->first();
            if ($next) {
                $next->update(['is_primary' => true]);
            }
        }

        return $this->ok(['deleted' => true]);
    }

    /** POST /merchant/products/{product}/variants — variante (ART-02). */
    public function storeVariant(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.update');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'attributes' => ['nullable', 'array'],
            'price_xof' => ['nullable', 'integer', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => $data['name'],
            'attributes' => $data['attributes'] ?? null,
            'price_xof' => $data['price_xof'] ?? null,
            'stock' => $data['stock'] ?? 0,
            'photo_path' => isset($data['photo']) || $request->hasFile('photo')
                ? $request->file('photo')?->store('products/'.$product->id.'/variants', 'public')
                : null,
        ]);

        return $this->created($variant->toArray());
    }

    /** PATCH /merchant/products/{product}/variants/{variant} */
    public function updateVariant(Request $request, Product $product, ProductVariant $variant): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.update');
        abort_unless($variant->product_id === $product->id, 404);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'attributes' => ['nullable', 'array'],
            'price_xof' => ['nullable', 'integer', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('products/'.$product->id.'/variants', 'public');
        }
        unset($data['photo']);

        $variant->update($data);

        return $this->ok($variant);
    }

    /** DELETE /merchant/products/{product}/variants/{variant} */
    public function destroyVariant(Request $request, Product $product, ProductVariant $variant): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.update');
        abort_unless($variant->product_id === $product->id, 404);

        $variant->delete();

        return $this->ok(['deleted' => true]);
    }

    /** PUT /merchant/products/{product}/stock — entrée/correction de stock (ART-03/10). */
    public function updateStock(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.update');

        $data = $request->validate([
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'type' => ['required', Rule::in([
                StockMovement::TYPE_ENTRY, StockMovement::TYPE_CORRECTION,
            ])],
            'quantity' => ['required', 'integer'], // entrée : positif ; correction : delta signé
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = DB::transaction(function () use ($product, $data, $request) {
            if (! empty($data['variant_id'])) {
                $variant = ProductVariant::where('product_id', $product->id)
                    ->lockForUpdate()->findOrFail($data['variant_id']);
                $newStock = max(0, $variant->stock + $data['quantity']);
                $variant->update(['stock' => $newStock]);
                $stockAfter = $newStock;
            } else {
                $newStock = max(0, $product->stock + $data['quantity']);
                $product->update(['stock' => $newStock]);
                $stockAfter = $newStock;
            }

            // État « épuisé » automatique (ART-04).
            if ($product->variants()->where('is_active', true)->exists()) {
                $total = (int) $product->variants()->where('is_active', true)->sum('stock');
                if ($product->status === Product::STATUS_PUBLISHED && $total <= 0) {
                    $product->update(['status' => Product::STATUS_SOLD_OUT]);
                } elseif ($product->status === Product::STATUS_SOLD_OUT && $total > 0) {
                    $product->update(['status' => Product::STATUS_PUBLISHED]);
                }
            } elseif ($product->status === Product::STATUS_PUBLISHED && $newStock <= 0) {
                $product->update(['status' => Product::STATUS_SOLD_OUT]);
            } elseif ($product->status === Product::STATUS_SOLD_OUT && $newStock > 0) {
                $product->update(['status' => Product::STATUS_PUBLISHED]);
            }

            $movement = $this->recordMovement(
                $product, $data['type'], $data['quantity'], $data['reason'] ?? null,
                $data['variant_id'] ?? null, $request->user()->id, $stockAfter
            );

            return ['stock' => $stockAfter, 'movement' => $movement];
        });

        return $this->ok($result);
    }

    /** GET /merchant/products/{product}/stock-movements — historique (ART-10). */
    public function stockMovements(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop);

        $movements = StockMovement::where('product_id', $product->id)
            ->with('variant:id,name', 'user:id,name')
            ->latest()
            ->paginate(30);

        return $this->ok($movements);
    }

    /** POST /merchant/products/{product}/duplicate — duplication (ART-09). */
    public function duplicate(Request $request, Product $product): JsonResponse
    {
        ShopAccess::authorize($request->user(), $product->shop, 'products.create');

        $copy = DB::transaction(function () use ($product) {
            $new = $product->replicate(['view_count', 'sold_count', 'status']);
            $new->title = $product->title.' (copie)';
            $new->status = Product::STATUS_DRAFT;
            $new->stock = 0;
            $new->push();

            foreach ($product->variants as $variant) {
                $v = $variant->replicate();
                $v->product_id = $new->id;
                $v->stock = 0;
                $v->push();
            }

            foreach ($product->photos as $photo) {
                ProductPhoto::create([
                    'product_id' => $new->id,
                    'path' => $photo->path,
                    'position' => $photo->position,
                    'is_primary' => $photo->is_primary,
                ]);
            }

            $new->tags()->sync($product->tags()->pluck('tags.id'));

            return $new;
        });

        return $this->created(new ProductResource($copy->load(['photos', 'category', 'variants', 'tags', 'shop'])));
    }

    /** POST /merchant/shops/{shop}/products/bulk — prix/stock en lot (ART-09). */
    public function bulkUpdate(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop, 'products.update');

        $data = $request->validate([
            'updates' => ['required', 'array', 'min:1', 'max:100'],
            'updates.*.id' => ['required', 'integer'],
            'updates.*.price_xof' => ['sometimes', 'integer', 'min:0'],
            'updates.*.stock' => ['sometimes', 'integer', 'min:0'],
            'updates.*.status' => ['sometimes', Rule::in([
                Product::STATUS_DRAFT, Product::STATUS_PUBLISHED,
                Product::STATUS_HIDDEN, Product::STATUS_ARCHIVED,
            ])],
        ]);

        $updated = 0;
        DB::transaction(function () use ($data, $shop, &$updated) {
            foreach ($data['updates'] as $update) {
                $product = $shop->products()->whereKey($update['id'])->first();
                if (! $product) {
                    continue;
                }
                $product->update(collect($update)->except('id')->all());
                $updated++;
            }
        });

        return $this->ok(['updated' => $updated]);
    }

    // ------------------------------------------------------------------

    private function productRules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => [$req, 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'price_xof' => [$req, 'integer', 'min:0'],
            'promo_price_xof' => ['nullable', 'integer', 'min:0', ...($partial ? [] : ['lt:price_xof'])],
            'promo_starts_at' => ['nullable', 'date'],
            'promo_ends_at' => ['nullable', 'date', 'after:promo_starts_at'],
            'condition' => ['sometimes', Rule::in(['new', 'used'])],
            'package_size' => ['sometimes', Rule::in(['small', 'medium', 'large', 'fragile'])],
            'status' => ['sometimes', Rule::in([
                Product::STATUS_DRAFT, Product::STATUS_PUBLISHED,
                Product::STATUS_HIDDEN, Product::STATUS_ARCHIVED,
            ])],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'stock_alert_threshold' => ['sometimes', 'integer', 'min:0'],
            'variants' => ['sometimes', 'array'],
            'variants.*.name' => ['required', 'string', 'max:120'],
            'variants.*.attributes' => ['nullable', 'array'],
            'variants.*.price_xof' => ['nullable', 'integer', 'min:0'],
            'variants.*.stock' => ['sometimes', 'integer', 'min:0'],
            'tags' => ['sometimes', 'array'],
            'tags.*' => ['string', 'max:60'],
            'photos' => ['sometimes', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['image', 'max:8192'],
        ];
    }

    private function assertPublishAllowed(Request $request, Shop $shop, string $status): void
    {
        if ($status === Product::STATUS_PUBLISHED) {
            ShopAccess::authorize($request->user(), $shop, 'products.publish');
        }
    }

    private function syncVariants(Product $product, ?array $variants): void
    {
        if ($variants === null) {
            return;
        }

        $keep = [];
        foreach ($variants as $v) {
            $variant = ! empty($v['id'])
                ? $product->variants()->find($v['id'])
                : null;
            $variant ??= new ProductVariant(['product_id' => $product->id]);
            $variant->fill([
                'name' => $v['name'],
                'attributes' => $v['attributes'] ?? null,
                'price_xof' => $v['price_xof'] ?? null,
                'stock' => $v['stock'] ?? $variant->stock ?? 0,
                'is_active' => $v['is_active'] ?? true,
            ]);
            $variant->save();
            $keep[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keep)->delete();
    }

    private function syncTags(Product $product, ?array $tags): void
    {
        if ($tags === null) {
            return;
        }

        $ids = collect($tags)->map(function (string $name) {
            $tag = Tag::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );

            return $tag->id;
        });

        $product->tags()->sync($ids);
    }

    private function storePhotos(Product $product, Request $request): void
    {
        foreach ($request->file('photos', []) as $i => $file) {
            if ($product->photos()->count() >= self::MAX_PHOTOS) {
                break;
            }
            ProductPhoto::create([
                'product_id' => $product->id,
                'path' => $file->store('products/'.$product->id, 'public'),
                'position' => $product->photos()->count(),
                'is_primary' => $i === 0 && $product->photos()->count() === 0,
            ]);
        }
    }

    private function recordMovement(
        Product $product, string $type, int $quantity, ?string $reason = null,
        ?int $variantId = null, ?int $userId = null, ?int $stockAfter = null
    ): StockMovement {
        if ($stockAfter === null) {
            $stockAfter = $variantId
                ? (int) ProductVariant::find($variantId)?->stock
                : (int) $product->fresh()->stock;
        }

        return StockMovement::create([
            'product_id' => $product->id,
            'variant_id' => $variantId,
            'shop_id' => $product->shop_id,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $stockAfter,
            'reason' => $reason,
        ]);
    }
}
