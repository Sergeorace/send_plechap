<?php

namespace App\Modules\Products\Http\Controllers;

use App\Modules\Products\Http\Resources\ProductResource;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Support\Models\Report;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Models\Shop;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicProductController extends ApiController
{
    /**
     * GET /catalog/products — catalogue public paginé avec recherche,
     * filtres (catégorie, prix, boutique, quartier, disponibilité) et tri.
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'category' => ['sometimes', 'string'], // slug ou id
            'shop' => ['sometimes', 'string'],    // slug ou id
            'neighborhood' => ['sometimes', 'string'],
            'min_price' => ['sometimes', 'integer', 'min:0'],
            'max_price' => ['sometimes', 'integer', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'featured' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'in:newest,price_asc,price_desc,popularity'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Product::query()
            ->where('status', Product::STATUS_PUBLISHED)
            ->whereHas('shop', fn (Builder $q) => $q->whereIn('status', [
                Shop::STATUS_ACTIVE, Shop::STATUS_TEMPORARILY_CLOSED,
            ]))
            ->with(['photos', 'category', 'shop']);

        if (! empty($data['q'])) {
            $term = '%'.str_replace(['%', '_'], '', $data['q']).'%';
            $query->where(function (Builder $q) use ($term) {
                $q->whereRaw('LOWER(title) LIKE LOWER(?)', [$term])
                    ->orWhereRaw('LOWER(description) LIKE LOWER(?)', [$term]);
            });
        }

        if (! empty($data['category'])) {
            $category = is_numeric($data['category'])
                ? Category::find($data['category'])
                : Category::where('slug', $data['category'])->first();
            if ($category) {
                $ids = collect([$category->id])->merge($category->children()->pluck('id'));
                $query->whereIn('category_id', $ids);
            }
        }

        if (! empty($data['shop'])) {
            $shop = is_numeric($data['shop'])
                ? Shop::find($data['shop'])
                : Shop::where('slug', $data['shop'])->first();
            if ($shop) {
                $query->where('shop_id', $shop->id);
            }
        }

        if (! empty($data['neighborhood'])) {
            $query->whereHas('shop.pickupNeighborhood', function (Builder $q) use ($data) {
                $q->where('slug', $data['neighborhood'])
                    ->orWhereRaw('LOWER(name) LIKE LOWER(?)', ['%'.$data['neighborhood'].'%']);
            });
        }

        if (isset($data['min_price'])) {
            $query->where('price_xof', '>=', $data['min_price']);
        }
        if (isset($data['max_price'])) {
            $query->where('price_xof', '<=', $data['max_price']);
        }

        if (! empty($data['in_stock'])) {
            $query->where('stock', '>', 0)
                ->whereDoesntHave('variants', fn (Builder $v) => $v->where('stock', '<=', 0));
        }

        if (! empty($data['featured'])) {
            $query->where('is_featured', true);
        }

        match ($data['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price_xof'),
            'price_desc' => $query->orderByDesc('price_xof'),
            'popularity' => $query->orderByDesc('sold_count')->orderByDesc('view_count'),
            default => $query->latest(),
        };

        $products = $query->paginate((int) ($data['per_page'] ?? 20));

        // Compteur de vues (légère incrémentation asynchrone en prod).
        Product::whereIn('id', $products->pluck('id'))->increment('view_count');

        return $this->ok(ProductResource::collection($products));
    }

    /** POST /catalog/products/{product}/report — signalement d'un produit (ART-07). */
    public function report(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Report::create([
            'reporter_id' => $request->user()->id,
            'target_type' => 'product',
            'target_id' => $product->id,
            'reason' => $data['reason'],
            'description' => $data['description'] ?? null,
            'status' => 'pending',
        ]);

        return $this->ok(['message' => 'Signalement enregistré.'], null, 201);
    }

    /** GET /catalog/products/{product} — fiche produit complète. */
    public function show(Product $product): JsonResponse
    {
        abort_unless(
            $product->status === Product::STATUS_PUBLISHED
                && $product->shop->isPubliclyVisible(),
            404
        );

        $product->load(['photos', 'category', 'shop.pickupCity', 'shop.pickupNeighborhood', 'variants', 'tags']);

        $similar = Product::where('status', Product::STATUS_PUBLISHED)
            ->where('id', '!=', $product->id)
            ->where('shop_id', $product->shop_id)
            ->with(['photos', 'shop'])
            ->latest()
            ->limit(6)
            ->get();

        $reviews = Review::where('product_id', $product->id)
            ->where('status', 'published')
            ->with('author:id,name')
            ->latest()
            ->limit(10)
            ->get();

        $avg = Review::where('product_id', $product->id)
            ->where('status', 'published')->avg('rating');
        $count = Review::where('product_id', $product->id)
            ->where('status', 'published')->count();

        $product->setAttribute('rating_avg', $avg);
        $product->setAttribute('reviews_count', $count);

        return $this->ok([
            'product' => new ProductResource($product),
            'similar_products' => ProductResource::collection($similar),
            'reviews' => $reviews,
        ]);
    }
}
