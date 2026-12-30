<?php

namespace App\Modules\Shops\Http\Controllers;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Http\Resources\ShopResource;
use App\Modules\Shops\Models\Shop;
use App\Modules\Shops\Models\ShopEmployee;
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
    /** GET /merchant/shops — boutiques dont l'utilisateur est propriétaire ou employé. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $employeeShopIds = ShopEmployee::where('user_id', $user->id)
            ->where('status', 'active')
            ->pluck('shop_id');

        $shops = Shop::where(fn ($q) => $q
            ->where('owner_id', $user->id)
            ->orWhereIn('id', $employeeShopIds))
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
        $merchantRole = Role::where('slug', 'merchant')->first();
        if ($merchantRole && ! $user->hasRole('merchant') && ! $user->hasRole('shop_employee')) {
            $user->roles()->syncWithoutDetaching([$merchantRole->id]);
        }

        return $this->created(new ShopResource($shop->load(['pickupCity', 'pickupNeighborhood'])));
    }

    /** GET /merchant/shops/{shop} — fiche détaillée (propriétaire ou employé). */
    public function show(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $shop->load(['pickupCity', 'pickupNeighborhood', 'hours', 'settings', 'category', 'employees.user:id,name,phone']);

        return $this->ok([
            'shop' => new ShopResource($shop),
            'hours' => $shop->hours,
            'settings' => $shop->settings,
            'employees' => $shop->employees,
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

    /** GET /merchant/shops/{shop}/employees — liste des employés. */
    public function employees(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        return $this->ok($shop->employees()->with('user:id,name,phone')->get());
    }

    /** POST /merchant/shops/{shop}/employees — invitation par téléphone (RF-BOU-09 / CPT-06). */
    public function storeEmployee(Request $request, Shop $shop): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'position' => ['sometimes', Rule::in(['manager', 'employee'])],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [Rule::in([
                'products.create', 'products.update', 'products.publish',
                'orders.view', 'orders.manage',
            ])], // jamais finances.* (RF-CPT-06)
        ]);

        $user = User::where('phone', $data['phone'])->firstOrFail();

        $employee = ShopEmployee::updateOrCreate(
            ['shop_id' => $shop->id, 'user_id' => $user->id],
            [
                'position' => $data['position'] ?? 'employee',
                'permissions' => $data['permissions'] ?? [
                    'products.create', 'products.update', 'products.publish',
                    'orders.view', 'orders.manage',
                ],
                'status' => 'active',
            ]
        );

        $employeeRole = Role::where('slug', 'shop_employee')->first();
        if ($employeeRole) {
            $user->roles()->syncWithoutDetaching([$employeeRole->id]);
        }

        return $this->created($employee->load('user:id,name,phone')->toArray());
    }

    /** DELETE /merchant/shops/{shop}/employees/{employee} — retrait d'un employé. */
    public function destroyEmployee(Request $request, Shop $shop, ShopEmployee $employee): JsonResponse
    {
        ShopAccess::authorize($request->user(), $shop);
        abort_unless($employee->shop_id === $shop->id, 404);

        $employee->delete();

        return $this->ok(['deleted' => true]);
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
