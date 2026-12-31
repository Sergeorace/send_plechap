<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\Address;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use App\Modules\Users\Models\Role;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tests de sécurité transverses : authentification requise, enforcement
 * des rôles et isolation inter-ressources (IDOR).
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $merchantA;

    private User $merchantB;

    private User $courierUser;

    private User $admin;

    private Shop $shopA;

    private Shop $shopB;

    private Product $productA;

    private Product $productB;

    private Order $orderA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);
        $this->seed(SubscriptionPlansSeeder::class);

        $this->customer = User::factory()->create();
        $this->merchantA = User::factory()->create();
        $this->merchantB = User::factory()->create();
        $this->courierUser = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $city = City::where('slug', 'lome')->firstOrFail();
        $hood = Neighborhood::where('city_id', $city->id)->firstOrFail();
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-sec', 'is_active' => true]);

        $this->shopA = Shop::create([
            'owner_id' => $this->merchantA->id, 'name' => 'Shop A', 'slug' => 'shop-a-sec',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id, 'pickup_neighborhood_id' => $hood->id,
        ]);
        $this->shopB = Shop::create([
            'owner_id' => $this->merchantB->id, 'name' => 'Shop B', 'slug' => 'shop-b-sec',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id, 'pickup_neighborhood_id' => $hood->id,
        ]);
        $this->productA = Product::create([
            'shop_id' => $this->shopA->id, 'category_id' => $category->id,
            'title' => 'Produit A', 'price_xof' => 1000, 'status' => Product::STATUS_PUBLISHED, 'stock' => 5,
        ]);
        $this->productB = Product::create([
            'shop_id' => $this->shopB->id, 'category_id' => $category->id,
            'title' => 'Produit B', 'price_xof' => 1000, 'status' => Product::STATUS_PUBLISHED, 'stock' => 5,
        ]);

        // Commande de la boutique A passée par le client.
        $address = Address::create([
            'user_id' => $this->customer->id, 'label' => 'home',
            'city_id' => $city->id, 'neighborhood_id' => $hood->id,
            'landmark' => 'Repère', 'latitude' => 6.14, 'longitude' => 1.23,
            'position_confirmed' => true, 'is_default' => true,
        ]);
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $this->productA->id, 'quantity' => 1])->assertOk();
        $this->postJson('/api/v1/orders/checkout', [
            'address_id' => $address->id, 'payment_method' => 'cash_on_delivery',
        ])->assertCreated();
        $this->orderA = Order::latest()->firstOrFail();
    }

    // ---------------- Authentification requise ----------------

    public function test_protected_endpoints_require_authentication(): void
    {
        // Le setUp a authentifié le client via Sanctum::actingAs — on repart
        // d'un guard vierge pour simuler un vrai invité.
        $this->app['auth']->forgetGuards();

        $endpoints = [
            ['get', '/api/v1/me'],
            ['get', '/api/v1/orders'],
            ['get', '/api/v1/notifications'],
            ['get', '/api/v1/support/tickets'],
            ['get', '/api/v1/merchant/shops'],
            ['get', '/api/v1/courier/me'],
            ['get', '/api/v1/subscriptions/mine'],
            ['get', '/api/v1/disputes/mine'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $response = $this->{$method.'Json'}($uri);
            $this->assertSame(401, $response->status(), "$method $uri devrait exiger une authentification");
        }
    }

    public function test_guest_cart_and_checkout_are_public_by_design(): void
    {
        $this->app['auth']->forgetGuards();

        // Panier invité : accessible sans compte (checkout invité supporté).
        $this->getJson('/api/v1/cart')->assertOk();

        // Checkout sans compte ni guest_phone → 422 (pas 401).
        $this->postJson('/api/v1/orders/checkout', ['payment_method' => 'cash_on_delivery'])
            ->assertStatus(422);
    }

    public function test_public_endpoints_stay_public(): void
    {
        $this->getJson('/api/v1/home')->assertOk();
        $this->getJson('/api/v1/catalog/products')->assertOk();
        $this->getJson("/api/v1/shops/{$this->shopA->slug}")->assertOk();
        $this->getJson('/api/v1/support/faq')->assertOk();
        $this->getJson('/api/v1/app/config')->assertOk();
        $this->getJson('/api/v1/geo/cities')->assertOk();
    }

    // ---------------- Isolation inter-ressources (IDOR) ----------------

    public function test_merchant_cannot_access_other_shops_resources(): void
    {
        Sanctum::actingAs($this->merchantB);

        // Boutique A invisible pour le commerçant B.
        $this->getJson("/api/v1/merchant/shops/{$this->shopA->id}")->assertForbidden();
        $this->getJson("/api/v1/merchant/shops/{$this->shopA->id}/orders")->assertForbidden();
        $this->getJson("/api/v1/merchant/shops/{$this->shopA->id}/reports")->assertForbidden();
        $this->patchJson("/api/v1/merchant/shops/{$this->shopA->id}", ['name' => 'Hack'])->assertForbidden();

        // Produit de la boutique A non modifiable par B.
        $this->patchJson("/api/v1/merchant/products/{$this->productA->id}", ['title' => 'Hack'])->assertForbidden();
        $this->deleteJson("/api/v1/merchant/products/{$this->productA->id}")->assertForbidden();
        $this->putJson("/api/v1/merchant/products/{$this->productA->id}/stock", [
            'type' => 'entry', 'quantity' => 10,
        ])->assertForbidden();

        // Commande de la boutique A non gérable par B.
        $this->getJson("/api/v1/merchant/orders/{$this->orderA->id}")->assertForbidden();
        $this->postJson("/api/v1/merchant/orders/{$this->orderA->id}/confirm")->assertForbidden();
    }

    public function test_merchant_can_access_own_shop_but_not_client_data(): void
    {
        Sanctum::actingAs($this->merchantA);

        $this->getJson("/api/v1/merchant/shops/{$this->shopA->id}")->assertOk();
        $this->getJson("/api/v1/merchant/shops/{$this->shopA->id}/orders")->assertOk();
        $this->getJson("/api/v1/merchant/orders/{$this->orderA->id}")->assertOk();

        // Le commerçant n'accède pas aux ressources client privées.
        $this->getJson('/api/v1/orders')->assertOk(); // liste vide ou ses propres commandes invitées
        $this->getJson("/api/v1/orders/{$this->orderA->id}")->assertForbidden();
        $this->getJson('/api/v1/notifications')->assertOk();
    }

    public function test_customer_cannot_access_merchant_or_courier_spaces(): void
    {
        Sanctum::actingAs($this->customer);

        // /merchant/shops liste les boutiques de l'utilisateur : vide pour un client.
        $this->getJson('/api/v1/merchant/shops')->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/courier/me')->assertNotFound(); // pas de dossier livreur
        $this->getJson('/api/v1/courier/deliveries')->assertNotFound(); // idem : pas de profil livreur
    }

    public function test_any_user_can_open_a_shop_pending_validation(): void
    {
        // RF-BOU-01 : tout utilisateur authentifié peut créer une boutique ;
        // elle reste `pending` jusqu'à validation admin.
        Sanctum::actingAs($this->customer);
        $response = $this->postJson('/api/v1/merchant/shops', [
            'name' => 'Ma Boutique', 'slug' => 'ma-boutique-sec',
        ]);
        $response->assertCreated();
        $shop = Shop::where('slug', 'ma-boutique-sec')->firstOrFail();
        $this->assertSame('pending', $shop->status);
        $this->assertSame($this->customer->id, $shop->owner_id);
    }

    public function test_courier_cannot_access_merchant_resources(): void
    {
        $courier = Courier::create([
            'user_id' => $this->courierUser->id, 'status' => Courier::STATUS_ACTIVE, 'vehicle_type' => 'moto',
        ]);
        $this->assertNotNull($courier);

        Sanctum::actingAs($this->courierUser);
        $this->getJson('/api/v1/merchant/shops')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/merchant/shops/{$this->shopA->id}/orders")->assertForbidden();
        $this->getJson('/api/v1/courier/me')->assertOk();
    }

    public function test_admin_endpoints_reject_non_admin_roles(): void
    {
        foreach ([$this->customer, $this->merchantA, $this->courierUser] as $user) {
            Sanctum::actingAs($user);
            $this->getJson('/api/v1/admin/users')->assertForbidden();
            $this->getJson('/api/v1/admin/shops')->assertForbidden();
            $this->getJson('/api/v1/admin/reports/overview')->assertForbidden();
            $this->getJson('/api/v1/admin/support/tickets')->assertForbidden();
            $this->getJson('/api/v1/admin/audit-logs')->assertForbidden();
            $this->getJson('/api/v1/admin/disputes')->assertForbidden();
            $this->getJson('/api/v1/admin/reviews')->assertForbidden();
        }
    }

    public function test_admin_can_access_admin_endpoints(): void
    {
        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/admin/users')->assertOk();
        $this->getJson('/api/v1/admin/shops')->assertOk();
        $this->getJson('/api/v1/admin/reports/overview')->assertOk();
        $this->getJson('/api/v1/admin/audit-logs')->assertOk();
    }

    public function test_guest_order_cannot_be_accessed_by_other_users(): void
    {
        // Commande invité (sans compte) : le client suivant ne peut pas la voir.
        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->getJson("/api/v1/orders/{$this->orderA->id}")->assertForbidden();
    }

    public function test_notifications_are_private_to_owner(): void
    {
        // Une notification du client n'est pas lisible par un autre.
        app(NotificationService::class)
            ->notify($this->customer->id, 'test_security', ['k' => 'v']);
        $notif = AppNotification::where('user_id', $this->customer->id)->latest()->firstOrFail();

        Sanctum::actingAs($this->merchantA);
        $this->postJson("/api/v1/notifications/{$notif->id}/read")->assertForbidden();

        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/notifications/{$notif->id}/read")->assertOk();
    }
}
