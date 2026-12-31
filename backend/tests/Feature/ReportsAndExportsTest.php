<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use App\Modules\Shops\Models\Shop;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Users\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportsAndExportsTest extends TestCase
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
        $user = User::factory()->create();

        return Shop::create([
            'owner_id' => $user->id,
            'name' => 'Boutique rapports',
            'slug' => 'boutique-rapports-'.uniqid(),
            'status' => Shop::STATUS_ACTIVE,
        ]);
    }

    public function test_admin_subscription_stats(): void
    {
        $shop = $this->shop();
        $essentiel = SubscriptionPlan::where('slug', 'essentiel')->firstOrFail();
        $pro = SubscriptionPlan::where('slug', 'pro')->where('audience', 'merchant')->firstOrFail();
        $free = SubscriptionPlan::where('slug', 'free')->where('audience', 'merchant')->firstOrFail();

        foreach ([
            ['plan' => $essentiel, 'status' => 'active'],
            ['plan' => $pro, 'status' => 'active'],
            ['plan' => $free, 'status' => 'past_due'],
        ] as $item) {
            Subscription::create([
                'subscriber_type' => 'shop',
                'subscriber_id' => $shop->id,
                'plan_id' => $item['plan']->id,
                'status' => $item['status'],
                'started_at' => now(),
                'current_period_ends_at' => now()->addMonth(),
            ]);
        }

        Sanctum::actingAs($this->admin());

        $this->getJson('/api/v1/admin/subscriptions/stats')
            ->assertOk()
            ->assertJsonPath('data.total_subscriptions', 3)
            ->assertJsonPath('data.mrr_xof', 11500)
            ->assertJsonPath('data.unpaid', 1)
            ->assertJsonPath('data.by_status.active', 2)
            ->assertJsonPath('data.by_status.past_due', 1);
    }

    public function test_admin_can_export_payments_csv(): void
    {
        $client = User::factory()->create();
        $order = Order::create([
            'order_number' => 'PL-EXPORT-1',
            'user_id' => $client->id,
            'shop_id' => $this->shop()->id,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'paid',
            'payment_method' => 'mobile_money',
            'subtotal_xof' => 10000,
            'delivery_fee_xof' => 0,
            'total_xof' => 10000,
            'delivery_fee_payer' => 'customer',
            'delivery_address_snapshot' => [],
        ]);

        Payment::create([
            'reference' => 'PAY-EXPORT-1',
            'provider' => 'tmoney',
            'payable_type' => 'order',
            'payable_id' => $order->id,
            'amount_xof' => 10000,
            'currency' => 'XOF',
            'status' => 'succeeded',
            'idempotency_key' => 'pay-export-1'.uniqid(),
        ]);

        Sanctum::actingAs($this->admin());

        $response = $this->getJson('/api/v1/admin/payments/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('PAY-EXPORT-1', $response->streamedContent());
    }
}