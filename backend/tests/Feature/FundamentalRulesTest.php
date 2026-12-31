<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Products\Models\Category;
use App\Modules\Shops\Models\Shop;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Modules\Users\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Verrouille les quatre règles métier fondamentales du cahier des charges.
 */
class FundamentalRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function roleId(string $slug): int
    {
        return (int) Role::where('slug', $slug)->value('id');
    }

    private function merchant(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach($this->roleId('merchant'));

        return $user;
    }

    private function createShop(User $merchant, string $name = 'Boutique'): Shop
    {
        Sanctum::actingAs($merchant);

        $response = $this->postJson('/api/v1/merchant/shops', [
            'name' => $name,
            'category_id' => Category::create(['name' => 'Mode', 'slug' => 'mode-test', 'is_active' => true])->id,
        ])->assertCreated();

        return Shop::where('slug', $response->json('data.slug'))->firstOrFail();
    }

    public function test_user_cannot_gain_a_second_role_through_the_api(): void
    {
        $client = User::factory()->create();
        $client->roles()->attach($this->roleId('client'));
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/merchant/shops', ['name' => 'Boutique Interdite'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'role_conflict');

        $this->assertSame(1, $client->fresh()->roles()->count());
        $this->assertSame(0, Shop::where('owner_id', $client->id)->count());
    }

    public function test_database_enforces_a_single_role_per_user(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach($this->roleId('merchant'));

        $this->expectException(\Illuminate\Database\QueryException::class);
        $user->roles()->attach($this->roleId('client'));
    }

    public function test_merchant_cannot_own_a_second_shop(): void
    {
        $merchant = $this->merchant();
        $this->createShop($merchant, 'Première boutique');

        $this->postJson('/api/v1/merchant/shops', ['name' => 'Deuxième boutique'])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'shop_already_exists');

        $this->assertSame(1, Shop::where('owner_id', $merchant->id)->count());
    }

    public function test_database_enforces_one_shop_per_merchant(): void
    {
        $merchant = $this->merchant();
        $this->createShop($merchant, 'Boutique 1');

        $this->expectException(\Illuminate\Database\QueryException::class);
        Shop::create([
            'owner_id' => $merchant->id,
            'name' => 'Boutique directe',
            'slug' => 'boutique-directe-unique',
        ]);
    }

    public function test_no_shop_employee_entity_or_endpoints_exist(): void
    {
        $this->assertFalse(Schema::hasTable('shop_employees'));
        $this->assertFalse(class_exists(\App\Modules\Shops\Models\ShopEmployee::class));

        $merchant = $this->merchant();
        $shop = $this->createShop($merchant, 'Boutique sans employés');

        $this->assertSame(1, $merchant->shops()->count());

        Sanctum::actingAs($merchant);
        $this->getJson("/api/v1/merchant/shops/{$shop->id}/employees")->assertNotFound();
        $this->postJson("/api/v1/merchant/shops/{$shop->id}/employees", ['phone' => '+22890000009'])
            ->assertNotFound();
    }

    public function test_delivery_cannot_exist_without_an_order(): void
    {
        $this->assertTrue(Schema::hasColumn('deliveries', 'order_id'));

        $merchant = $this->merchant();
        $shop = $this->createShop($merchant, 'Boutique livraison');
        Sanctum::actingAs($merchant);

        // Aucun identifiant de commande : la création est refusée.
        $this->postJson("/api/v1/merchant/shops/{$shop->id}/deliveries", [])
            ->assertStatus(422);

        $this->postJson("/api/v1/merchant/shops/{$shop->id}/deliveries", [
            'order_id' => 999999,
        ])->assertStatus(422);

        // La base refuse une livraison orpheline (order_id NOT NULL).
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('deliveries')->insert([
            'tracking_number' => 'ORPHAN001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_delivery_is_created_from_an_existing_confirmed_order(): void
    {
        $merchant = $this->merchant();
        $shop = $this->createShop($merchant, 'Boutique commande');
        Sanctum::actingAs($merchant);

        $client = User::factory()->create();
        $client->roles()->attach($this->roleId('client'));

        $order = \App\Modules\Orders\Models\Order::create([
            'order_number' => 'PL-TEST-0001',
            'user_id' => $client->id,
            'shop_id' => $shop->id,
            'status' => \App\Modules\Orders\Models\Order::STATUS_CONFIRMED,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash_on_delivery',
            'subtotal_xof' => 10000,
            'delivery_fee_xof' => 2000,
            'total_xof' => 12000,
            'delivery_fee_payer' => 'customer',
            'delivery_address_snapshot' => [],
        ]);

        $response = $this->postJson("/api/v1/merchant/shops/{$shop->id}/deliveries", [
            'order_id' => $order->id,
        ])->assertCreated();

        $this->assertSame($order->id, (int) $response->json('data.order_id'));
        $this->assertSame(1, Delivery::where('order_id', $order->id)->count());
    }

    public function test_subscription_plans_do_not_apply_employee_or_shop_limits(): void
    {
        $this->seed(\Database\Seeders\SubscriptionPlansSeeder::class);

        $free = SubscriptionPlan::where('slug', 'free')->where('audience', 'merchant')->firstOrFail();
        $pro = SubscriptionPlan::where('slug', 'pro')->where('audience', 'merchant')->firstOrFail();

        $this->assertArrayNotHasKey('max_employees', $free->limits);
        $this->assertArrayNotHasKey('max_shops', $pro->limits);
        $this->assertSame(10000, $pro->limits['max_products']);

        $merchant = $this->merchant();
        $shop = $this->createShop($merchant, 'Boutique sans limite employé');

        $limits = app(SubscriptionService::class)->limitsForShop($shop->id);

        $this->assertArrayNotHasKey('max_employees', $limits);
        $this->assertArrayNotHasKey('max_shops', $limits);
        $this->assertArrayHasKey('max_products', $limits);
        $this->assertSame(1, $merchant->shops()->count());
    }
}