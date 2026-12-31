<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\GpsPosition;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    private Category $category;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);

        $owner = User::factory()->create();
        $this->owner = $owner;
        $city = City::where('slug', 'lome')->firstOrFail();
        $hood = Neighborhood::where('city_id', $city->id)->firstOrFail();

        $this->shop = Shop::create([
            'owner_id' => $owner->id,
            'name' => 'Boutique Afi',
            'slug' => 'boutique-afi',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id,
            'pickup_neighborhood_id' => $hood->id,
            'pickup_latitude' => 6.13,
            'pickup_longitude' => 1.22,
        ]);

        $this->category = Category::create([
            'name' => 'Mode', 'slug' => 'mode', 'is_active' => true,
        ]);
    }

    private function makeProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'shop_id' => $this->shop->id,
            'category_id' => $this->category->id,
            'title' => 'Robe bazin riche',
            'price_xof' => 15000,
            'status' => Product::STATUS_PUBLISHED,
            'stock' => 5,
        ], $overrides));
    }

    public function test_home_returns_sections(): void
    {
        $this->makeProduct(['is_featured' => true]);

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonStructure(['data' => [
                'banners', 'categories', 'featured_products', 'new_shops',
                'available_couriers_count', 'delivery_tariffs',
            ]]);
    }

    public function test_catalog_lists_only_published_products_of_active_shops(): void
    {
        $this->makeProduct();
        $this->makeProduct(['title' => 'Produit brouillon', 'status' => Product::STATUS_DRAFT]);
        $this->makeProduct(['title' => 'Produit suspendu', 'status' => Product::STATUS_HIDDEN]);

        $response = $this->getJson('/api/v1/catalog/products');
        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Robe bazin riche', $response->json('data.0.title'));
    }

    public function test_catalog_search_and_filters(): void
    {
        $this->makeProduct(['title' => 'Robe bazin']);
        $this->makeProduct(['title' => 'Téléphone Samsung', 'price_xof' => 150000]);

        $this->getJson('/api/v1/catalog/products?q=bazin')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/catalog/products?min_price=100000')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/catalog/products?category=mode')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_catalog_sort_by_price(): void
    {
        $this->makeProduct(['title' => 'Cher', 'price_xof' => 50000]);
        $this->makeProduct(['title' => 'Moins cher', 'price_xof' => 5000]);

        $response = $this->getJson('/api/v1/catalog/products?sort=price_asc');
        $prices = collect($response->json('data'))->pluck('price_xof');
        $this->assertSame([5000, 50000], $prices->values()->all());
    }

    public function test_product_detail_hides_unpublished(): void
    {
        $product = $this->makeProduct();
        $draft = $this->makeProduct(['title' => 'Brouillon', 'status' => Product::STATUS_DRAFT]);

        $this->getJson("/api/v1/catalog/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.product.title', 'Robe bazin riche');

        $this->getJson("/api/v1/catalog/products/{$draft->id}")->assertNotFound();
    }

    public function test_shop_public_page_and_slug_alias(): void
    {
        $this->makeProduct();

        $this->getJson('/api/v1/shops/boutique-afi')
            ->assertOk()
            ->assertJsonPath('data.shop.slug', 'boutique-afi')
            ->assertJsonCount(1, 'data.products');

        $this->getJson('/api/v1/boutique/boutique-afi')
            ->assertOk()
            ->assertJsonPath('data.shop.name', 'Boutique Afi');
    }

    public function test_suspended_shop_is_not_public(): void
    {
        $this->shop->update(['status' => Shop::STATUS_SUSPENDED]);
        $this->getJson('/api/v1/shops/boutique-afi')->assertNotFound();
    }

    public function test_tracking_by_short_code_without_account(): void
    {
        $order = Order::create([
            'order_number' => 'PL-TEST-TRACK',
            'user_id' => $this->owner->id,
            'shop_id' => $this->shop->id,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash_on_delivery',
            'subtotal_xof' => 15000,
            'delivery_fee_xof' => 0,
            'total_xof' => 15000,
            'delivery_fee_payer' => 'customer',
            'delivery_address_snapshot' => [],
        ]);

        $courier = Courier::create([
            'user_id' => User::factory()->create()->id,
            'status' => Courier::STATUS_ACTIVE,
            'vehicle_type' => 'moto',
            'rating_average' => 4.6,
        ]);

        $delivery = Delivery::create([
            'tracking_number' => 'TRK-2026-000001',
            'short_code' => 'A1B2C3',
            'order_id' => $order->id,
            'shop_id' => $this->shop->id,
            'courier_id' => $courier->id,
            'dropoff_latitude' => 6.14,
            'dropoff_longitude' => 1.23,
            'status' => Delivery::STATUS_IN_TRANSIT,
            'type' => 'standard',
        ]);

        GpsPosition::create([
            'courier_id' => $courier->id,
            'delivery_id' => $delivery->id,
            'latitude' => 6.131,
            'longitude' => 1.221,
            'recorded_at' => now(),
        ]);

        $this->getJson('/api/v1/track/A1B2C3')
            ->assertOk()
            ->assertJsonPath('data.tracking_number', 'TRK-2026-000001')
            ->assertJsonPath('data.status', 'in_transit')
            ->assertJsonStructure(['data' => ['eta' => ['minutes', 'distance_remaining_m', 'speed_kmh']]]);

        $eta = $this->getJson('/api/v1/track/A1B2C3')->json('data.eta');
        $this->assertIsInt($eta['minutes']);
        $this->assertGreaterThan(0, $eta['minutes']);
        $this->assertGreaterThan(0, $eta['distance_remaining_m']);

        $this->getJson('/api/v1/track/INCONNU')->assertNotFound();
    }

    public function test_categories_tree(): void
    {
        $parent = Category::create(['name' => 'Beauté', 'slug' => 'beaute', 'is_active' => true]);
        Category::create(['name' => 'Parfums', 'slug' => 'parfums', 'parent_id' => $parent->id, 'is_active' => true]);
        Category::create(['name' => 'Inactif', 'slug' => 'inactif', 'is_active' => false]);

        $response = $this->getJson('/api/v1/categories')->assertOk();
        $names = collect($response->json('data'))->pluck('slug');
        $this->assertContains('beaute', $names);
        $this->assertNotContains('inactif', $names);
    }

    public function test_delivery_pricing_endpoint(): void
    {
        $this->getJson('/api/v1/delivery-pricing')->assertOk();
    }
}
