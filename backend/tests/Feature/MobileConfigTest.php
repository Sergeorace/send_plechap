<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\Address;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Administration\Models\AppVersion;
use App\Modules\Administration\Models\FeatureFlag;
use App\Modules\Administration\Models\IdempotencyKey;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);
    }

    public function test_app_config_returns_defaults_without_versions(): void
    {
        $this->getJson('/api/v1/app/config?platform=android&version=1.0.0')
            ->assertOk()
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.update.required', false)
            ->assertJsonStructure(['data' => ['features', 'config' => ['gps_interval_seconds']]]);
    }

    public function test_app_config_force_update_and_flags(): void
    {
        AppVersion::create([
            'platform' => 'android',
            'min_version' => '1.2.0',
            'latest_version' => '2.0.0',
            'store_url' => 'https://play.google.com/store/apps/details?id=td.plechap',
            'force_update' => true,
        ]);
        FeatureFlag::create(['key' => 'new_checkout', 'enabled' => true, 'rules' => ['value' => 'v2']]);
        FeatureFlag::create(['key' => 'ios_only', 'enabled' => true, 'rules' => ['platform' => ['ios']]]);

        // Version trop ancienne + force_update → update requis.
        $this->getJson('/api/v1/app/config?platform=android&version=1.0.0')
            ->assertOk()
            ->assertJsonPath('data.update.required', true)
            ->assertJsonPath('data.app_version.latest_version', '2.0.0')
            ->assertJsonPath('data.features.new_checkout', 'v2')
            ->assertJsonMissingPath('data.features.ios_only');

        // Version à jour → pas de mise à jour requise.
        $this->getJson('/api/v1/app/config?platform=android&version=2.0.0')
            ->assertOk()
            ->assertJsonPath('data.update.required', false)
            ->assertJsonPath('data.update.recommended', false);
    }

    public function test_min_version_blocks_even_without_force(): void
    {
        AppVersion::create([
            'platform' => 'ios',
            'min_version' => '3.0.0',
            'latest_version' => '3.1.0',
            'force_update' => false,
        ]);

        $this->getJson('/api/v1/app/config?platform=ios&version=2.9.0')
            ->assertOk()
            ->assertJsonPath('data.update.required', true);
    }

    public function test_checkout_idempotency_key_replays_response(): void
    {
        [$customer, $address, $product] = $this->fixtures();
        Sanctum::actingAs($customer);

        // Remplit le panier puis commande deux fois avec la même clé.
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id, 'quantity' => 1,
        ])->assertOk();

        $payload = [
            'address_id' => $address->id,
            'payment_method' => 'cash_on_delivery',
        ];

        $first = $this->withHeader('Idempotency-Key', 'checkout-abc-123')
            ->postJson('/api/v1/orders/checkout', $payload);
        $first->assertCreated();
        $orderNumber = $first->json('data.orders.0.order_number');
        $this->assertNotNull($orderNumber);

        // Rejeu : même clé → même réponse, aucune commande supplémentaire.
        $second = $this->withHeader('Idempotency-Key', 'checkout-abc-123')
            ->postJson('/api/v1/orders/checkout', $payload);
        $second->assertCreated()
            ->assertHeader('Idempotent-Replay', 'true')
            ->assertJsonPath('data.orders.0.order_number', $orderNumber);

        $this->assertSame(1, Order::count());
        $this->assertSame(1, IdempotencyKey::count());

        // Clé différente → nouvelle commande (panier reconstitué).
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id, 'quantity' => 1,
        ])->assertOk();
        $third = $this->withHeader('Idempotency-Key', 'checkout-abc-456')
            ->postJson('/api/v1/orders/checkout', $payload);
        $third->assertCreated();
        $this->assertSame(2, Order::count());
    }

    private array $fixturesCache = [];

    private function fixtures(): array
    {
        if ($this->fixturesCache) {
            return $this->fixturesCache;
        }
        $city = City::where('slug', 'lome')->firstOrFail();
        $hood = Neighborhood::where('city_id', $city->id)->firstOrFail();
        $customer = User::factory()->create();
        $merchant = User::factory()->create();
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-mob', 'is_active' => true]);
        $shop = Shop::create([
            'owner_id' => $merchant->id, 'name' => 'Shop MOB', 'slug' => 'shop-mob',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id, 'pickup_neighborhood_id' => $hood->id,
            'pickup_latitude' => 6.13, 'pickup_longitude' => 1.22,
        ]);
        $product = Product::create([
            'shop_id' => $shop->id, 'category_id' => $category->id,
            'title' => 'Produit MOB', 'price_xof' => 5000,
            'status' => Product::STATUS_PUBLISHED, 'stock' => 10,
        ]);
        $address = Address::create([
            'user_id' => $customer->id, 'label' => 'home',
            'city_id' => $city->id, 'neighborhood_id' => $hood->id,
            'landmark' => 'Repère', 'latitude' => 6.14, 'longitude' => 1.23,
            'position_confirmed' => true, 'is_default' => true,
        ]);

        return $this->fixturesCache = [$customer, $address, $product];
    }
}
