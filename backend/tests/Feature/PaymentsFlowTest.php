<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\Address;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Models\CourierAvailability;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\Incident;
use App\Modules\Deliveries\Services\DeliveryService;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Escrow;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\WebhookEvent;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use App\Modules\Users\Models\Role;
use App\Modules\Wallet\Models\Wallet;
use App\Modules\Wallet\Models\WalletTransaction;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentsFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $merchant;

    private User $admin;

    private Shop $shop;

    private Product $product;

    private Address $address;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);
        $this->seed(SubscriptionPlansSeeder::class);

        $this->customer = User::factory()->create();
        $this->merchant = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $city = City::where('slug', 'lome')->firstOrFail();
        $hood = Neighborhood::where('city_id', $city->id)->firstOrFail();
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-pay', 'is_active' => true]);

        $this->shop = Shop::create([
            'owner_id' => $this->merchant->id, 'name' => 'Shop Pay', 'slug' => 'shop-pay',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id, 'pickup_neighborhood_id' => $hood->id,
            'pickup_latitude' => 6.13, 'pickup_longitude' => 1.22,
        ]);
        $this->product = Product::create([
            'shop_id' => $this->shop->id, 'category_id' => $category->id,
            'title' => 'Produit Pay', 'price_xof' => 10000,
            'status' => Product::STATUS_PUBLISHED, 'stock' => 10,
        ]);
        $this->address = Address::create([
            'user_id' => $this->customer->id, 'label' => 'home',
            'city_id' => $city->id, 'neighborhood_id' => $hood->id,
            'landmark' => 'Repère', 'latitude' => 6.14, 'longitude' => 1.23,
            'position_confirmed' => true, 'is_default' => true,
        ]);
    }

    private function checkout(string $method = 'cash_on_delivery'): Order
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', [
            'product_id' => $this->product->id, 'quantity' => 1,
        ])->assertOk();

        $response = $this->postJson('/api/v1/orders/checkout', [
            'address_id' => $this->address->id,
            'payment_method' => $method,
        ]);
        $response->assertCreated();

        return Order::latest()->firstOrFail();
    }

    public function test_cod_order_settles_on_delivery(): void
    {
        $order = $this->checkout('cash_on_delivery');

        // Livreur en ligne : la livraison passe en `offered` à la confirmation.
        $courierUser = User::factory()->create();
        $courier = Courier::create([
            'user_id' => $courierUser->id, 'status' => Courier::STATUS_ACTIVE, 'vehicle_type' => 'moto',
        ]);
        CourierAvailability::create([
            'courier_id' => $courier->id, 'status' => 'online',
            'latitude' => 6.131, 'longitude' => 1.221, 'last_seen_at' => now(),
        ]);

        // Confirmation commerçant → livraison → attribution manuelle → delivered.
        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/orders/{$order->id}/confirm")->assertOk();

        $delivery = $order->fresh()->delivery ?? Delivery::where('order_id', $order->id)->firstOrFail();

        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/deliveries/{$delivery->id}/assign", [
            'courier_id' => $courier->id,
        ])->assertOk();

        $service = app(DeliveryService::class);
        $service->transition($delivery->fresh(), Delivery::STATUS_PICKED_UP, $courierUser->id, 'courier');
        $service->transition($delivery->fresh(), Delivery::STATUS_IN_TRANSIT, $courierUser->id, 'courier');
        $service->transition($delivery->fresh(), Delivery::STATUS_ARRIVED, $courierUser->id, 'courier');
        $service->transition($delivery->fresh(), Delivery::STATUS_DELIVERED, $courierUser->id, 'courier');

        // Commande soldée, wallet boutique crédité, commission plateforme créée.
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('delivered', $order->fresh()->status);

        $wallet = Wallet::where('owner_type', 'shop')->where('owner_id', $this->shop->id)->firstOrFail();
        // Base = total - frais livraison ; commission = offre gratuite 12 %.
        $expectedBase = $order->total_xof - $order->delivery_fee_xof;
        $expectedNet = $expectedBase - (int) round($expectedBase * 12 / 100);
        $this->assertSame($expectedNet, $wallet->balance_xof);
        $this->assertSame(1, WalletTransaction::where('wallet_id', $wallet->id)->count());
    }

    public function test_prepay_initiation_manual_payment_escrow(): void
    {
        $order = $this->checkout('tmoney');
        $this->assertSame('pending', $order->payment_status);

        // Le checkout a initié un paiement tmoney en attente.
        $payment = Payment::where('payable_type', 'order')->where('payable_id', $order->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame('tmoney', $payment->provider);

        // Paiement sandbox `manual` via l'endpoint dédié → confirmé + séquestre.
        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/orders/{$order->id}/pay", [
            'provider' => 'manual', 'phone' => '+22890000000',
        ])->assertCreated()->assertJsonPath('data.status', 'succeeded');

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(1, Escrow::where('status', 'held')->count());

        // Un second paiement sur commande payée est refusé.
        $this->postJson("/api/v1/orders/{$order->id}/pay", ['provider' => 'manual'])
            ->assertStatus(422);
    }

    public function test_webhook_idempotent_processing(): void
    {
        $order = $this->checkout('flooz');
        $payment = Payment::where('payable_id', $order->id)->firstOrFail();

        $payload = [
            'event_id' => 'evt-001',
            'type' => 'payment.succeeded',
            'reference' => $payment->reference,
            'status' => 'succeeded',
        ];

        $this->postJson('/api/v1/webhooks/payments/manual', $payload)->assertOk()
            ->assertJsonPath('data.status', 'processed');

        $this->assertSame('succeeded', $payment->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);

        // Doublon : même event_id → aucun réeffet, statut journalisé.
        $this->postJson('/api/v1/webhooks/payments/manual', $payload)->assertOk();
        $this->assertSame(1, WebhookEvent::count());
        $this->assertSame('processed', WebhookEvent::first()->status);
    }

    public function test_admin_refund(): void
    {
        $order = $this->checkout('cash_on_delivery');

        // Simule un paiement réussi puis remboursement admin.
        $payment = Payment::create([
            'reference' => 'PAY-TEST-001', 'provider' => 'manual',
            'payable_type' => 'order', 'payable_id' => $order->id,
            'amount_xof' => $order->total_xof, 'status' => Payment::STATUS_SUCCEEDED,
            'confirmed_at' => now(),
        ]);

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund", [
            'amount_xof' => $order->total_xof, 'reason' => 'Test remboursement',
        ])->assertCreated()->assertJsonPath('data.status', 'processed');

        $this->assertSame(Payment::STATUS_REFUNDED, $payment->fresh()->status);
    }

    private function makeOrder(string $number, int $total): Order
    {
        return Order::create([
            'order_number' => $number,
            'user_id' => $this->customer->id,
            'shop_id' => $this->shop->id,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash_on_delivery',
            'subtotal_xof' => $total,
            'delivery_fee_xof' => 0,
            'total_xof' => $total,
            'delivery_fee_payer' => 'customer',
            'delivery_address_snapshot' => [],
        ]);
    }

    public function test_cod_collection_and_cashbox(): void
    {
        $courierUser = User::factory()->create();
        $courier = Courier::create([
            'user_id' => $courierUser->id, 'status' => Courier::STATUS_ACTIVE, 'vehicle_type' => 'moto',
        ]);

        // Livraison simple COD.
        $delivery = Delivery::create([
            'tracking_number' => 'TRK-TEST-1', 'short_code' => 'COD123',
            'order_id' => $this->makeOrder('PL-TEST-COD-1', 15000)->id,
            'shop_id' => $this->shop->id, 'client_id' => $this->customer->id,
            'status' => Delivery::STATUS_IN_TRANSIT, 'courier_id' => $courier->id,
            'cod_method' => 'cash', 'cod_amount_xof' => 15000,
            'pickup_latitude' => 6.13, 'pickup_longitude' => 1.22,
            'dropoff_latitude' => 6.14, 'dropoff_longitude' => 1.23,
        ]);

        Sanctum::actingAs($courierUser);
        $this->postJson("/api/v1/courier/deliveries/{$delivery->id}/cod", [
            'amount_xof' => 15000, 'method' => 'cash',
        ])->assertOk()
            ->assertJsonPath('data.mismatch', false)
            ->assertJsonPath('data.cashbox.cash_held_xof', 15000);

        $this->assertSame(15000, $delivery->fresh()->collected_amount_xof);

        // Écart → incident payment_refused créé.
        $delivery2 = Delivery::create([
            'tracking_number' => 'TRK-TEST-2', 'order_id' => $this->makeOrder('PL-TEST-COD-2', 10000)->id,
            'status' => Delivery::STATUS_IN_TRANSIT,
            'courier_id' => $courier->id, 'shop_id' => $this->shop->id,
            'cod_method' => 'cash', 'cod_amount_xof' => 10000,
        ]);
        $this->postJson("/api/v1/courier/deliveries/{$delivery2->id}/cod", [
            'amount_xof' => 8000, 'method' => 'cash',
        ])->assertOk()->assertJsonPath('data.mismatch', true);

        $this->assertSame(1, Incident::count());
    }
}
