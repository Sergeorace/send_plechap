<?php

namespace App\Modules\Shops\Http\Controllers;

use App\Modules\Products\Http\Resources\ProductResource;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Http\Resources\ShopResource;
use App\Modules\Shops\Models\Shop;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicShopController extends ApiController
{
    /** GET /shops — annuaire des boutiques visibles. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['sometimes', 'string', 'max:120'],
            'category' => ['sometimes', 'string'],
            'neighborhood' => ['sometimes', 'string'],
            'verified' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'in:newest,popular,name'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Shop::query()
            ->whereIn('status', [Shop::STATUS_ACTIVE, Shop::STATUS_TEMPORARILY_CLOSED])
            ->withCount('products')
            ->with(['pickupCity', 'pickupNeighborhood', 'hours']);

        if (! empty($data['q'])) {
            $term = '%'.str_replace(['%', '_'], '', $data['q']).'%';
            $query->where(function (Builder $q) use ($term) {
                $q->whereRaw('LOWER(name) LIKE LOWER(?)', [$term])
                    ->orWhereRaw('LOWER(description) LIKE LOWER(?)', [$term]);
            });
        }

        if (! empty($data['category'])) {
            $query->whereHas('category', fn (Builder $c) => $c->where('slug', $data['category']));
        }

        if (! empty($data['neighborhood'])) {
            $query->whereHas('pickupNeighborhood', fn (Builder $n) => $n
                ->where('slug', $data['neighborhood'])
                ->orWhereRaw('LOWER(name) LIKE LOWER(?)', ['%'.$data['neighborhood'].'%']));
        }

        if (! empty($data['verified'])) {
            $query->where('is_verified', true);
        }

        match ($data['sort'] ?? 'newest') {
            'popular' => $query->orderByDesc('visit_count'),
            'name' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return $this->ok(ShopResource::collection(
            $query->paginate((int) ($data['per_page'] ?? 20))
        ));
    }

    /** GET /shops/{slug} — fiche boutique publique (/boutique/slug). */
    public function show(string $slug): JsonResponse
    {
        $shop = Shop::where('slug', $slug)
            ->whereIn('status', [Shop::STATUS_ACTIVE, Shop::STATUS_TEMPORARILY_CLOSED])
            ->with(['pickupCity', 'pickupNeighborhood', 'hours', 'settings', 'category'])
            ->withCount('products')
            ->firstOrFail();

        // Compteur de visites (RF-BOU-08).
        $shop->increment('visit_count');

        $products = $shop->products()
            ->where('status', 'published')
            ->with(['photos', 'category'])
            ->latest()
            ->paginate(20);

        $reviews = Review::where('shop_id', $shop->id)
            ->where('status', 'published')
            ->with('author:id,name')
            ->latest()
            ->limit(10)
            ->get();

        $avg = Review::where('shop_id', $shop->id)
            ->where('status', 'published')->avg('rating');
        $shop->setAttribute('rating_avg', $avg);

        return $this->ok([
            'shop' => new ShopResource($shop),
            'products' => ProductResource::collection($products),
            'reviews' => $reviews,
            'hours' => $shop->hours->map(fn ($h) => [
                'day_of_week' => $h->day_of_week,
                'opens_at' => $h->opens_at?->format('H:i'),
                'closes_at' => $h->closes_at?->format('H:i'),
                'is_closed' => $h->is_closed,
            ]),
            'settings' => $shop->settings ? [
                'accepted_payments' => $shop->settings->accepted_payments,
                'delivery_fee_payer' => $shop->settings->delivery_fee_payer,
                'free_delivery_threshold_xof' => $shop->settings->free_delivery_threshold_xof,
                'return_policy' => $shop->settings->return_policy,
                'whatsapp_orders_enabled' => $shop->settings->whatsapp_orders_enabled,
            ] : null,
        ]);
    }
}
