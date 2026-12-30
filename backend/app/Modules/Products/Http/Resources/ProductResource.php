<?php

namespace App\Modules\Products\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->when($this->relationLoaded('photos') || $request->routeIs('*product*'), $this->description),
            'price_xof' => $this->price_xof,
            'promo_price_xof' => $this->promo_price_xof,
            'effective_price_xof' => $this->effectivePriceXof(),
            'promo_active' => $this->isPromoActive(),
            'condition' => $this->condition,
            'package_size' => $this->package_size,
            'status' => $this->status,
            'stock' => $this->availableStock(),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($p) => [
                'id' => $p->id,
                'url' => $p->path,
                'is_primary' => $p->is_primary,
            ])),
            'primary_photo' => $this->whenLoaded('photos', fn () => $this->primaryPhoto()?->path),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ]),
            'shop' => $this->whenLoaded('shop', fn () => [
                'id' => $this->shop->id,
                'name' => $this->shop->name,
                'slug' => $this->shop->slug,
                'logo' => $this->shop->logo_path,
                'is_verified' => $this->shop->is_verified,
            ]),
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->where('is_active', true)->map(fn ($v) => [
                'id' => $v->id,
                'name' => $v->name,
                'attributes' => $v->attributes,
                'price_xof' => $v->effectivePriceXof(),
                'stock' => $v->stock,
                'photo' => $v->photo_path,
            ])),
            'rating_average' => $this->when(isset($this->rating_avg), fn () => round((float) $this->rating_avg, 1)),
            'reviews_count' => $this->when(isset($this->reviews_count), fn () => (int) $this->reviews_count),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
