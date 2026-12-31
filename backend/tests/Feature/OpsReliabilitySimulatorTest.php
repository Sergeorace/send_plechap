<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\GpsPosition;
use App\Modules\Deliveries\Models\Incident;
use App\Modules\Orders\Models\Order;
use App\Modules\Shops\Models\Shop;
use App\Modules\Users\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OpsReliabilitySimulatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SubscriptionPlansSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach((int) Role::where('slug', 'admin')->value('id'));

        return $user;
    }

    private function shop(): Shop
    {
        $owner = User::factory()->create();

        return Shop::create([
            'owner_id' => $owner->id,
            'name' => 'Boutique ops',
            'slug' => 'boutique-ops-'.uniqid(),
            'status' => Shop::STATUS_ACTIVE,
        ]);
    }

    private function order(Shop $shop, User $client): Order
    {
        return Order::create([
            'order_number' => 'PL-OPS-'.uniqid(),
            'user_id' => $client->id,
            'shop_id' => $shop->id,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash_on_delivery',
            'subtotal_xof' => 10000,
            'delivery_fee_xof' => 1000,
            'total_xof' => 11000,
            'delivery_fee_payer' => 'customer',
            'delivery_address_snapshot' => [],
        ]);
    }

    public function test_admin_ops_alerts_include_late_deliveries(): void
    {
        $shop = $this->shop();
        $client = User::factory()->create();
        $order = $this->order($shop, $client);

        $delivery = Delivery::create([
            'tracking_number' => 'TRK-OPS-LATE',
            'order_id' => $order->id,
            'shop_id' => $shop->id,
            'client_id' => $client->id,
            'status' => Delivery::STATUS_IN_TRANSIT,
        ]);
        $delivery->update(['status' => Delivery::STATUS_IN_TRANSIT]);
        DB::table('deliveries')->where('id', $delivery->id)->update(['updated_at' => now()->subMinutes(45)]);

        $gapOrder = $this->order($shop, $client);
        Delivery::create([
            'tracking_number' => 'TRK-OPS-CASH',
            'order_id' => $gapOrder->id,
            'shop_id' => $shop->id,
            'client_id' => $client->id,
            'status' => Delivery::STATUS_DELIVERED,
            'cod_amount_xof' => 5000,
            'collected_amount_xof' => 4000,
        ]);

        Sanctum::actingAs($this->admin());

        $response = $this->getJson('/api/v1/admin/ops/alerts')
            ->assertOk()
            ->assertJsonPath('data.metrics.late_deliveries', 1)
            ->assertJsonPath('data.metrics.cash_gap_deliveries', 1);

        $this->assertTrue(collect($response->json('data.alerts'))->contains(fn ($alert) => $alert['key'] === 'cash_gap'));
    }

    public function test_admin_reliability_score_for_a_customer(): void
    {
        $shop = $this->shop();
        $client = User::factory()->create();

        $delivered = $this->order($shop, $client);
        $failed = $this->order($shop, $client);
        $cancelled = $this->order($shop, $client);

        Delivery::create([
            'tracking_number' => 'TRK-REL-1',
            'order_id' => $delivered->id,
            'shop_id' => $shop->id,
            'client_id' => $client->id,
            'status' => Delivery::STATUS_DELIVERED,
        ]);
        Delivery::create([
            'tracking_number' => 'TRK-REL-2',
            'order_id' => $failed->id,
            'shop_id' => $shop->id,
            'client_id' => $client->id,
            'status' => Delivery::STATUS_FAILED,
        ]);
        Delivery::create([
            'tracking_number' => 'TRK-REL-3',
            'order_id' => $cancelled->id,
            'shop_id' => $shop->id,
            'client_id' => $client->id,
            'status' => Delivery::STATUS_CANCELLED,
        ]);
        Incident::create([
            'order_id' => $delivered->id,
            'reported_by' => $client->id,
            'type' => Incident::TYPE_OTHER,
            'description' => 'Incident de test',
            'status' => 'open',
        ]);

        Sanctum::actingAs($this->admin());

        $this->getJson("/api/v1/admin/users/{$client->id}/reliability")
            ->assertOk()
            ->assertJsonPath('data.score', 55)
            ->assertJsonPath('data.completed', 1)
            ->assertJsonPath('data.failed', 1)
            ->assertJsonPath('data.cancelled', 1)
            ->assertJsonPath('data.incidents', 1);
    }

    public function test_subscription_simulator_recommends_the_best_offer(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/v1/subscriptions/simulator?audience=merchant&monthly_orders=40&avg_ticket_xof=10000')
            ->assertOk()
            ->assertJsonPath('data.recommended.slug', 'pro')
            ->assertJsonPath('data.recommended.estimated_cost_xof', 20000);

        $this->assertCount(4, $response->json('data.options'));
    }

    public function test_three_suspicious_positions_suspend_the_courier(): void
    {
        $shop = $this->shop();
        $client = User::factory()->create();
        $order = $this->order($shop, $client);

        $courierUser = User::factory()->create();
        $courier = Courier::create([
            'user_id' => $courierUser->id,
            'status' => Courier::STATUS_ACTIVE,
            'vehicle_type' => 'moto',
        ]);

        $delivery = Delivery::create([
            'tracking_number' => 'TRK-OPS-SUSPEND',
            'order_id' => $order->id,
            'shop_id' => $shop->id,
            'client_id' => $client->id,
            'courier_id' => $courier->id,
            'status' => Delivery::STATUS_IN_TRANSIT,
        ]);

        Sanctum::actingAs($courierUser);

        $this->postJson('/api/v1/courier/location', [
            'latitude' => 6.13, 'longitude' => 1.22, 'delivery_id' => $delivery->id,
        ])->assertOk();

        foreach ([[7.0, 1.2], [7.1, 1.2], [7.2, 1.2]] as [$lat, $lon]) {
            $this->postJson('/api/v1/courier/location', [
                'latitude' => $lat,
                'longitude' => $lon,
                'delivery_id' => $delivery->id,
            ])->assertOk();
        }

        $this->assertSame(Courier::STATUS_SUSPENDED, $courier->fresh()->status);
        $this->assertSame(3, GpsPosition::where('courier_id', $courier->id)->where('is_suspicious', true)->count());
    }
}