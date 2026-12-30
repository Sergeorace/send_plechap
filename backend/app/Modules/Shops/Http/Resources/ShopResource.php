<?php

namespace App\Modules\Shops\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShopResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'logo' => $this->logo_path,
            'banner' => $this->banner_path,
            'phone' => $this->phone,
            'whatsapp' => $this->whatsapp,
            'status' => $this->status,
            'is_verified' => $this->is_verified,
            'is_open' => $this->isOpenNow(),
            'pickup_address' => $this->pickup_address,
            'pickup_landmark' => $this->pickup_landmark,
            'city' => $this->whenLoaded('pickupCity', fn () => $this->pickupCity?->name),
            'neighborhood' => $this->whenLoaded('pickupNeighborhood', fn () => $this->pickupNeighborhood?->name),
            'rating_average' => $this->when(isset($this->rating_avg), fn () => round((float) $this->rating_avg, 1)),
            'products_count' => $this->whenCounted('products'),
            'welcome_message' => $this->welcome_message,
            'social_links' => $this->social_links,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
