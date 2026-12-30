<?php

namespace App\Modules\Vitrine\Http\Controllers;

use App\Modules\Addresses\Models\DeliveryTariff;
use App\Modules\Administration\Models\Banner;
use App\Modules\Administration\Models\InfoPage;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Products\Http\Resources\ProductResource;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Http\Resources\ShopResource;
use App\Modules\Shops\Models\Shop;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

class HomeController extends ApiController
{
    /** GET /home — agrégat de la page d'accueil vitrine (RF-VIT-01). */
    public function index(): JsonResponse
    {
        $visibleShops = fn () => Shop::whereIn('status', [Shop::STATUS_ACTIVE, Shop::STATUS_TEMPORARILY_CLOSED]);

        return $this->ok([
            'banners' => Banner::where('is_active', true)
                ->where('position', 'home_hero')
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                ->orderBy('position_order')
                ->get(['id', 'title', 'image_path', 'link']),
            'categories' => Category::whereNull('parent_id')->where('is_active', true)
                ->orderBy('position')->get(['id', 'name', 'slug', 'icon', 'image_path']),
            'featured_products' => ProductResource::collection(
                Product::where('status', Product::STATUS_PUBLISHED)
                    ->where('is_featured', true)
                    ->whereHas('shop', fn ($q) => $q->whereIn('status', [
                        Shop::STATUS_ACTIVE, Shop::STATUS_TEMPORARILY_CLOSED,
                    ]))
                    ->with(['photos', 'shop', 'category'])
                    ->latest()->limit(12)->get()
            ),
            'new_shops' => ShopResource::collection(
                $visibleShops()->withCount('products')->with(['pickupCity', 'pickupNeighborhood'])->latest()->limit(8)->get()
            ),
            'available_couriers_count' => Courier::where('status', Courier::STATUS_ACTIVE)
                ->whereHas('availability', fn ($q) => $q->where('status', 'online'))->count(),
            'delivery_tariffs' => DeliveryTariff::where('is_active', true)
                ->whereNull('shop_id')
                ->with('zone:id,name,slug')
                ->get(['id', 'zone_id', 'method', 'fee_xof', 'free_delivery_threshold_xof', 'fee_payer']),
        ]);
    }

    /** GET /info-pages/{slug} — pages d'information publiques (RF-VIT-09). */
    public function infoPage(string $slug): JsonResponse
    {
        $page = InfoPage::where('slug', $slug)
            ->where('is_published', true)
            ->whereIn('audience', ['public', 'all'])
            ->firstOrFail();

        return $this->ok([
            'slug' => $page->slug,
            'title' => $page->title,
            'content' => $page->content,
            'type' => $page->type,
            'locale' => $page->locale,
        ]);
    }

    /** GET /info-pages — liste des pages publiques. */
    public function infoPages(): JsonResponse
    {
        return $this->ok(InfoPage::where('is_published', true)
            ->whereIn('audience', ['public', 'all'])
            ->get(['slug', 'title', 'type', 'locale']));
    }

    /** GET /delivery-pricing — grille des tarifs de livraison. */
    public function deliveryPricing(): JsonResponse
    {
        return $this->ok(
            DeliveryTariff::where('is_active', true)
                ->whereNull('shop_id')
                ->with('zone:id,name,slug,city_id')
                ->get()
                ->groupBy('method')
                ->map(fn ($tariffs) => $tariffs->map(fn ($t) => [
                    'zone' => $t->zone?->name,
                    'zone_slug' => $t->zone?->slug,
                    'fee_xof' => $t->fee_xof,
                    'free_delivery_threshold_xof' => $t->free_delivery_threshold_xof,
                    'fee_payer' => $t->fee_payer,
                ]))
        );
    }
}
