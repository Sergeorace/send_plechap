<?php

namespace App\Modules\Shops\Http\Controllers;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Product;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Http\Resources\ShopResource;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Models\ShopHour;
use App\Modules\Shops\Models\ShopSetting;
use App\Modules\Shops\Support\ShopAccess;
use App\Modules\Users\Models\Role;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Espace commerçant : gestion des boutiques (BOU-01 à BOU-09).
 */
class MerchantShopController extends ApiController
{
    /** GET /merchant/shops — boutique propriétaire de l'utilisateur. */
    public function index(Request $request): JsonResponse
    {
        $shops = Shop::where('owner_id', $request->user()->id)
            ->withCount('products')
            ->with(['pickupCity', 'pickupNeighborhood'])
            ->latest()
            ->get();

        return $this->ok(ShopResource::collection($shops));
    }

    /** POST /merchant/shops — création d'une boutique (statut pending, RF-BOU-01/02). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:120', 'alpha_dash', 'unique:shops,slug'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'pickup_landmark' => ['nullable', 'string', 'max:255'],
            'pickup_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'pickup_neighborhood_id' => ['nullable', 'integer', 'exists:neighborhoods,id'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'hours' => ['sometimes', 'array'],
            'hours.*.day_of_week' => ['required_with:hours', 'integer', 'between:0,6'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'date_format:H:i', 'after:hours.*.opens_at'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();

        $existing = Shop::where('owner_id', $user->id)->first();
        if ($existing) {
            return $this->error('shop_already_exists', 'Vous possédez déjà une boutique. Un commerçant ne peut en posséder qu’une.', 409);
        }

        $currentRole = $user->roles()->first();
        if ($currentRole && $currentRole->slug !== 'merchant') {
            return $this->error('role_conflict', 'Ce compte a déjà un rôle. Utilisez un compte dédié pour devenir commerçant.', 409);
        }

        $shop = DB::transaction(function () use ($data, $user) {
            $slug = $data['slug'] ?? $this->uniqueSlug($data['name']);

            $shop = Shop::create([
                'owner_id' => $user->id,
                'category_id' => $data['category_id'] ?? null,
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'phone' => $data['phone'] ?? null,
                'whatsapp' => $data['whatsapp'] ?? null,
                'pickup_address' => $data['pickup_address'] ?? null,
                'pickup_landmark' => $data['pickup_landmark'] ?? null,
                'pickup_city_id' => $data['pickup_city_id'] ?? null,
                'pickup_neighborhood_id' => $data['pickup_neighborhood_id'] ?? null,
                'pickup_latitude' => $data['pickup_latitude'] ?? null,
                'pickup_longitude' => $data['pickup_longitude'] ?? null,
                'status' => Shop::STATUS_PENDING,
            ]);

            ShopSetting::create(['shop_id' => $shop->id]);

            foreach ($data['hours'] ?? [] as $hour) {
                ShopHour::create([
                    'shop_id' => $shop->id,
                    'day_of_week' => $hour['day_of_week'],
                    'opens_at' => $hour['opens_at'] ?? null,
                    'closes_at' => $hour['closes_at'] ?? null,
                    'is_closed' => $hour['is_closed'] ?? false,
                ]);
            }

            return $shop;
        });

        // Le propriétaire reçoit le rôle commerçant s'il ne l'a pas.
        // Un second rôle est jamais attribué (règle métier CPT).
        $merchantRole = Role::where('slug', 'merchant')->first();
        if ($merchantRole && ! $user->hasRole('merchant')) {
            $user->roles()->sync([$merchantRole->id]);
        }

        return $this->created(new ShopResource($shop->load(['pickupCity', 'pickupNeighborhood'])));
    }

    /** GET /merchant/shops/{shop} — fiche détaillée (propriétaire ou employé). */
    public function show(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

$shop->load(['pickupCity', 'pickupNeighborhood', 'hours', 'settings', 'category']);

        return $this->ok([
            'shop' => new ShopResource($shop),
            'hours' => $shop->hours,
            'settings' => $shop->settings,
        ]);
    }

    /** PATCH /merchant/shops/{shop} — informations, adresse de retrait, médias. */
    public function update(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'pickup_address' => ['nullable', 'string', 'max:255'],
            'pickup_landmark' => ['nullable', 'string', 'max:255'],
            'pickup_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'pickup_neighborhood_id' => ['nullable', 'integer', 'exists:neighborhoods,id'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'social_links' => ['nullable', 'array'],
            'welcome_message' => ['nullable', 'string', 'max:500'],
            'theme' => ['nullable', 'array'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'banner' => ['nullable', 'image', 'max:8192'],
        ]);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('shops/logos', 'public');
        }
        if ($request->hasFile('banner')) {
            $data['banner_path'] = $request->file('banner')->store('shops/banners', 'public');
        }

        unset($data['logo'], $data['banner']);
        $shop->update($data);

        return $this->ok(new ShopResource($shop->fresh(['pickupCity', 'pickupNeighborhood'])));
    }

    /** PATCH /merchant/shops/{shop}/status — fermeture temporaire / réouverture (RF-BOU-02). */
    public function updateStatus(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $data = $request->validate([
            'status' => ['required', Rule::in([
                Shop::STATUS_ACTIVE, Shop::STATUS_TEMPORARILY_CLOSED,
            ])],
        ]);

        // La suspension et la réactivation d'une boutique pending relèvent de l'admin.
        if ($shop->status === Shop::STATUS_PENDING || $shop->status === Shop::STATUS_SUSPENDED) {
            abort_unless($request->user()->isAdmin(), 403, 'Statut géré par l\'administration.');
        }

        $shop->update(['status' => $data['status']]);

        return $this->ok(new ShopResource($shop));
    }

    /** PUT /merchant/shops/{shop}/hours — remplacement des horaires hebdomadaires. */
    public function updateHours(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $data = $request->validate([
            'hours' => ['required', 'array', 'min:1', 'max:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:0,6', 'distinct'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'date_format:H:i', 'after:hours.*.opens_at'],
            'hours.*.is_closed' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($shop, $data) {
            $shop->hours()->delete();
            foreach ($data['hours'] as $hour) {
                ShopHour::create([
                    'shop_id' => $shop->id,
                    'day_of_week' => $hour['day_of_week'],
                    'opens_at' => $hour['opens_at'] ?? null,
                    'closes_at' => $hour['closes_at'] ?? null,
                    'is_closed' => $hour['is_closed'] ?? false,
                ]);
            }
        });

        return $this->ok($shop->hours()->orderBy('day_of_week')->get());
    }

    /** PUT /merchant/shops/{shop}/settings — paramètres boutique (RF-BOU-04). */
    public function updateSettings(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $data = $request->validate([
            'accepted_payments' => ['sometimes', 'array'],
            'accepted_payments.*' => [Rule::in(['tmoney', 'flooz', 'cash', 'card', 'cash_on_delivery'])],
            'delivery_fee_payer' => ['sometimes', Rule::in(['customer', 'merchant', 'split'])],
            'free_delivery_threshold_xof' => ['nullable', 'integer', 'min:0'],
            'return_policy' => ['nullable', 'string', 'max:5000'],
            'service_zones' => ['nullable', 'array'],
            'whatsapp_orders_enabled' => ['sometimes', 'boolean'],
        ]);

        $settings = ShopSetting::updateOrCreate(['shop_id' => $shop->id], $data);

        return $this->ok($settings);
    }

    /** GET /merchant/shops/{shop}/dashboard — indicateurs du jour (RF-BOU-03). */
    public function dashboard(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $todayOrders = Order::where('shop_id', $shop->id)->whereDate('created_at', today());
        $activeOrders = (clone $todayOrders)->whereIn('status', [
            Order::STATUS_PENDING_MERCHANT, Order::STATUS_CONFIRMED,
            Order::STATUS_PREPARING, Order::STATUS_READY,
        ])->count();

        return $this->ok([
            'orders_today' => (clone $todayOrders)->count(),
            'active_orders' => $activeOrders,
            'revenue_today_xof' => (int) (clone $todayOrders)
                ->where('payment_status', 'paid')->sum('total_xof'),
            'products_count' => $shop->products()->count(),
            'low_stock_count' => $shop->products()
                ->whereColumn('stock', '<=', 'stock_alert_threshold')->count(),
            'pending_remittance_xof' => 0, // alimenté par le module Wallet (phase 2)
            'recent_reviews' => Review::where('shop_id', $shop->id)
                ->latest()->limit(5)
                ->get(['id', 'rating', 'comment', 'created_at']),
        ]);
    }

    /** GET /merchant/shops/{shop}/share — liens de partage & QR (RF-BOU-05). */
    public function stats(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $orders = Order::where('shop_id', $shop->id);
        $today = now()->startOfDay();
        $visits = (int) Product::where('shop_id', $shop->id)->sum('view_count');
        $totalOrders = (clone $orders)->count();

        return $this->ok([
            'period' => [
                'today_orders' => (clone $orders)->where('created_at', '>=', $today)->count(),
            ],
            'orders' => [
                'total' => $totalOrders,
                'delivered' => (clone $orders)->where('status', Order::STATUS_DELIVERED)->count(),
                'by_status' => (clone $orders)->select('status')
                    ->selectRaw('count(*) as total')->groupBy('status')->pluck('total', 'status'),
            ],
            'revenue_xof' => (clone $orders)->where('status', Order::STATUS_DELIVERED)->sum('total_xof'),
            'visits' => $visits,
            'conversion_rate' => $visits > 0 ? round($totalOrders / $visits * 100, 2) : 0,
            'top_products' => Product::where('shop_id', $shop->id)
                ->orderByDesc('sold_count')->limit(5)
                ->get(['id', 'title', 'sold_count', 'stock']),
            'stockouts' => (clone $orders)->exists() ? Product::query()
                ->where('shop_id', $shop->id)->where('status', Product::STATUS_SOLD_OUT)->count() : 0,
        ]);
    }

    public function share(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $base = rtrim(config('app.url'), '/');

        return $this->ok([
            'shop_url' => "{$base}/boutique/{$shop->slug}",
            'api_url' => "{$base}/api/v1/shops/{$shop->slug}",
            'whatsapp_text' => "Découvrez {$shop->name} sur Pléchap : {$base}/boutique/{$shop->slug}",
            'products' => $shop->products()
                ->where('status', 'published')->limit(50)
                ->get(['id', 'title'])
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'url' => "{$base}/produit/{$p->id}",
                ]),
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'boutique';
        $slug = $base;
        $i = 2;
        while (Shop::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}

