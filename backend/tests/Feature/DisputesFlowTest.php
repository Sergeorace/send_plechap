<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Reviews\Models\Dispute;
use App\Modules\Shops\Models\Shop;
use App\Modules\Users\Models\Role;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DisputesFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $merchant;

    private User $admin;

    private User $outsider;

    private Shop $shop;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);

        $this->customer = User::factory()->create();
        $this->merchant = User::factory()->create();
        $this->outsider = User::factory()->create();
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(Role::where('slug', 'admin')->firstOrFail());

        $city = City::where('slug', 'lome')->firstOrFail();
        $hood = Neighborhood::where('city_id', $city->id)->firstOrFail();
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-dsp', 'is_active' => true]);

        $this->shop = Shop::create([
            'owner_id' => $this->merchant->id, 'name' => 'Shop DSP', 'slug' => 'shop-dsp',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id, 'pickup_neighborhood_id' => $hood->id,
        ]);
        $product = Product::create([
            'shop_id' => $this->shop->id, 'category_id' => $category->id,
            'title' => 'Produit DSP', 'price_xof' => 8000,
            'status' => Product::STATUS_PUBLISHED, 'stock' => 5,
        ]);

        $this->order = Order::create([
            'order_number' => 'PC-TEST-000001', 'user_id' => $this->customer->id,
            'shop_id' => $this->shop->id, 'status' => Order::STATUS_DELIVERED,
            'payment_method' => 'cash_on_delivery', 'payment_status' => 'paid',
            'subtotal_xof' => 8000, 'delivery_fee_xof' => 1000, 'total_xof' => 9000,
        ]);
    }

    public function test_client_opens_dispute_and_admin_resolves(): void
    {
        Sanctum::actingAs($this->customer);
        $response = $this->postJson('/api/v1/disputes', [
            'order_id' => $this->order->id,
            'reason' => 'wrong_item',
            'description' => 'Mauvais article reçu',
        ])->assertCreated();

        $response->assertJsonPath('data.opened_by_type', 'client')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonStructure(['data' => ['reference', 'sla_due_at']]);

        $dispute = Dispute::firstOrFail();
        $this->assertTrue($dispute->sla_due_at->isFuture());

        // Un tiers ne peut ni voir ni compléter le litige.
        Sanctum::actingAs($this->outsider);
        $this->getJson("/api/v1/disputes/{$dispute->id}")->assertForbidden();

        // Arbitrage admin : rejet motivé.
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/admin/disputes/{$dispute->id}/resolve", [
            'decision' => 'reject',
            'resolution' => 'Preuves insuffisantes, dossier classé.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.decision', 'reject');

        $this->assertNotNull($dispute->fresh()->decided_at);
    }

    public function test_merchant_can_open_dispute_on_own_order(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->postJson('/api/v1/disputes', [
            'order_id' => $this->order->id,
            'reason' => 'payment_refused',
            'description' => 'Client injoignable pour le règlement',
        ])->assertCreated()->assertJsonPath('data.opened_by_type', 'merchant');
    }

    public function test_dispute_on_foreign_order_forbidden(): void
    {
        Sanctum::actingAs($this->outsider);
        $this->postJson('/api/v1/disputes', [
            'order_id' => $this->order->id,
            'reason' => 'other',
        ])->assertForbidden();
    }

    public function test_admin_dispute_queue_with_sla(): void
    {
        Dispute::create([
            'reference' => 'DSP-TEST-1', 'order_id' => $this->order->id,
            'opened_by' => $this->customer->id, 'opened_by_type' => 'client',
            'reason' => 'late_delivery', 'status' => 'open',
            'sla_due_at' => now()->subHour(),
        ]);

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/admin/disputes?sla_breached=1')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.sla_breached', true);
    }
}
