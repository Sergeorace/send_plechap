<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\Address;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrdersFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $merchant;

    private User $merchantB;

    private Shop $shopA;

    private Shop $shopB;

    private Category $category;

    private City $city;

    private Neighborhood $hood;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);

        $this->customer = User::factory()->create();
        $this->merchant = User::factory()->create();
        $this->merchantB = User::factory()->create();
        $this->category = Category::create(['name' => 'Mode', 'slug' => 'mode', 'is_active' => true]);
        $this->city = City::where('slug', 'lome')->firstOrFail();
        $this->hood = Neighborhood::where('city_id', $this->city->id)->firstOrFail();

        $this->shopA = $this->makeShop(' Boutique A ', 'boutique-a');
        $this->shopB = $this->makeShop('Boutique B', 'boutique-b', $this->merchantB);

        // Adresse complète et confirmée (centre-ville de Lomé).
        $this->address = Address::create([
            'user_id' => $this->customer->id,
            'label' => 'home',
            'city_id' => $this->city->id,
            'neighborhood_id' => $this->hood->id,
            'landmark' => 'Face à la pharmacie',
            'latitude' => 6.14,
            'longitude' => 1.23,
            'position_confirmed' => true,
            'is_default' => true,
        ]);
    }

    private function makeShop(string $name, string $slug, ?User $owner = null): Shop
    {
        return Shop::create([
            'owner_id' => $owner?->id ?? $this->merchant->id,
            'name' => trim($name),
            'slug' => $slug,
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $this->city->id,
            'pickup_neighborhood_id' => $this->hood->id,
            'pickup_latitude' => 6.13,
            'pickup_longitude' => 1.22,
        ]);
    }

    private function makeProduct(Shop $shop, int $price = 10000, int $stock = 10): Product
    {
        return Product::create([
            'shop_id' => $shop->id,
            'category_id' => $this->category->id,
            'title' => 'Article '.$shop->slug,
            'price_xof' => $price,
            'status' => Product::STATUS_PUBLISHED,
            'stock' => $stock,
        ]);
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'address_id' => $this->address->id,
            'payment_method' => 'cash_on_delivery',
            'delivery_method' => 'standard',
        ], $overrides);
    }

    public function test_cart_guest_and_account(): void
    {
        $product = $this->makeProduct($this->shopA);

        // Panier invité.
        $this->withHeader('X-Guest-Token', 'guest-abc')
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->id, 'quantity' => 2,
            ])->assertOk()->assertJsonPath('data.items_count', 2);

        $this->withHeader('X-Guest-Token', 'guest-abc')
            ->getJson('/api/v1/cart')->assertOk()
            ->assertJsonPath('data.guest', true)
            ->assertJsonCount(1, 'data.groups');

        // Stock vérifié : ajout au-delà du stock refusé.
        $this->withHeader('X-Guest-Token', 'guest-abc')
            ->postJson('/api/v1/cart/items', [
                'product_id' => $product->id, 'quantity' => 20,
            ])->assertStatus(422);

        // Panier compte.
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $product->id, 'quantity' => 1,
        ])->assertOk()->assertJsonPath('data.items_count', 1);
    }

    public function test_checkout_splits_cart_into_one_order_per_shop(): void
    {
        $pA = $this->makeProduct($this->shopA, 10000);
        $pB = $this->makeProduct($this->shopB, 5000);

        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $pA->id, 'quantity' => 2]);
        $this->postJson('/api/v1/cart/items', ['product_id' => $pB->id, 'quantity' => 1]);

        $response = $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload())
            ->assertCreated();

        $this->assertSame(2, $response->json('data.orders_count'));

        $orders = Order::orderBy('id')->get();
        $this->assertCount(2, $orders);
        $this->assertEqualsCanonicalizing(
            [$this->shopA->id, $this->shopB->id],
            $orders->pluck('shop_id')->all()
        );

        // Frais de livraison centre-ville (500 XOF standard) sur chaque commande.
        foreach ($orders as $order) {
            $this->assertSame(Order::STATUS_PENDING_MERCHANT, $order->status);
            $this->assertSame(500, $order->delivery_fee_xof);
            $this->assertNotNull($order->merchant_confirm_deadline);
            $this->assertStringStartsWith('PC-', $order->order_number);
        }

        // Le panier est vidé.
        $this->assertSame(0, $this->customer->carts()->first()->items()->count());

        // Le stock n'est PAS décrémenté avant confirmation.
        $this->assertSame(10, $pA->fresh()->stock);
    }

    public function test_checkout_requires_complete_address(): void
    {
        $incomplete = Address::create([
            'user_id' => $this->customer->id,
            'label' => 'other',
            'city_id' => $this->city->id,
            'position_confirmed' => false,
        ]);

        $p = $this->makeProduct($this->shopA);
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $p->id, 'quantity' => 1]);

        $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload([
            'address_id' => $incomplete->id,
        ]))->assertStatus(422);
    }

    public function test_idempotent_checkout_returns_same_orders(): void
    {
        $p = $this->makeProduct($this->shopA);
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $p->id, 'quantity' => 1]);

        // Panier refilled for second call since first consumes it — recreate.
        $payload = $this->checkoutPayload(['idempotency_key' => 'idem-123']);
        $first = $this->postJson('/api/v1/orders/checkout', $payload)->assertCreated();

        $this->postJson('/api/v1/cart/items', ['product_id' => $p->id, 'quantity' => 1]);
        $second = $this->postJson('/api/v1/orders/checkout', $payload)->assertCreated();

        $this->assertSame(
            $first->json('data.orders.0.id'),
            $second->json('data.orders.0.id')
        );
        $this->assertSame(1, Order::count());
    }

    public function test_merchant_confirms_and_stock_decrements(): void
    {
        $p = $this->makeProduct($this->shopA, 10000, 5);
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $p->id, 'quantity' => 2]);
        $orderId = $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload())
            ->json('data.orders.0.id');

        // Un tiers ne peut pas confirmer.
        $intruder = User::factory()->create();
        Sanctum::actingAs($intruder);
        $this->postJson("/api/v1/merchant/orders/{$orderId}/confirm")->assertForbidden();

        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/orders/{$orderId}/confirm")->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertSame(3, $p->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $p->id, 'type' => 'sale', 'quantity' => -2,
        ]);

        // Avancement : preparing → ready.
        $this->postJson("/api/v1/merchant/orders/{$orderId}/status", ['status' => 'preparing'])->assertOk();
        $this->postJson("/api/v1/merchant/orders/{$orderId}/status", ['status' => 'ready'])->assertOk();
        $this->assertSame('ready', Order::find($orderId)->status);
    }

    public function test_client_cancel_after_confirm_restock(): void
    {
        $p = $this->makeProduct($this->shopA, 10000, 5);
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $p->id, 'quantity' => 2]);
        $orderId = $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload())
            ->json('data.orders.0.id');

        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/orders/{$orderId}/confirm");

        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/orders/{$orderId}/cancel", ['reason' => 'Changement d\'avis'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(5, $p->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $p->id, 'type' => 'cancellation', 'quantity' => 2,
        ]);
    }

    public function test_guest_checkout(): void
    {
        $p = $this->makeProduct($this->shopA);

        $this->withHeader('X-Guest-Token', 'guest-xyz')
            ->postJson('/api/v1/cart/items', ['product_id' => $p->id, 'quantity' => 1]);

        $this->withHeader('X-Guest-Token', 'guest-xyz')
            ->postJson('/api/v1/orders/checkout', [
                'city_id' => $this->city->id,
                'neighborhood_id' => $this->hood->id,
                'landmark' => 'Pres de la mosquee',
                'latitude' => 6.14,
                'longitude' => 1.23,
                'position_confirmed' => true,
                'guest_phone' => '+22890001122',
                'payment_method' => 'tmoney',
            ])->assertCreated()->assertJsonPath('data.orders_count', 1);

        $order = Order::firstOrFail();
        $this->assertSame('+22890001122', $order->guest_phone);
        $this->assertNull($order->user_id);
        $this->assertSame('pending', $order->payment_status);
    }

    public function test_manual_order_by_merchant(): void
    {
        $p = $this->makeProduct($this->shopA, 8000, 4);

        Sanctum::actingAs($this->merchant);
        $response = $this->postJson("/api/v1/merchant/shops/{$this->shopA->id}/orders/manual", [
            'customer_phone' => '+22891112233',
            'customer_name' => 'Aminata',
            'items' => [['product_id' => $p->id, 'quantity' => 2]],
            'payment_method' => 'paid_offline',
            'delivery_address' => ['landmark' => 'Marché'],
        ])->assertCreated();

        $this->assertSame('confirmed', $response->json('data.status'));
        $this->assertSame('manual', $response->json('data.source'));
        $this->assertSame(16000, $response->json('data.total_xof'));
        $this->assertSame(2, $p->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $p->id, 'type' => 'sale', 'quantity' => -2,
        ]);
    }

    public function test_order_history_receipt_and_reorder(): void
    {
        $p = $this->makeProduct($this->shopA, 7000, 10);
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $p->id, 'quantity' => 1]);
        $orderId = $this->postJson('/api/v1/orders/checkout', $this->checkoutPayload())
            ->json('data.orders.0.id');

        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(1, 'data.data');

        $this->getJson("/api/v1/orders/{$orderId}")
            ->assertOk()
            ->assertJsonPath('data.order_number', fn ($n) => str_starts_with($n, 'PC-'))
            ->assertJsonStructure(['data' => ['status_history']]);

        $this->getJson("/api/v1/orders/{$orderId}/receipt")
            ->assertOk()
            ->assertJsonPath('data.total_xof', 7500); // 7000 + 500 livraison

        // Reprise en un clic : l'article revient au panier.
        $this->postJson("/api/v1/orders/{$orderId}/reorder")->assertOk()
            ->assertJsonPath('data.added', 1);
        $this->assertSame(1, $this->customer->carts()->first()->items()->count());
    }
}
