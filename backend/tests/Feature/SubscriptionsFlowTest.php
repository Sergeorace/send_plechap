<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Shops\Models\Shop;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionInvoice;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Subscriptions\Services\SubscriptionService;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubscriptionsFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $merchant;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);
        $this->seed(SubscriptionPlansSeeder::class);

        $this->merchant = User::factory()->create();
        $city = City::where('slug', 'lome')->firstOrFail();
        $hood = Neighborhood::where('city_id', $city->id)->firstOrFail();
        $this->shop = Shop::create([
            'owner_id' => $this->merchant->id, 'name' => 'Shop ABO', 'slug' => 'shop-abo',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id, 'pickup_neighborhood_id' => $hood->id,
            'pickup_latitude' => 6.13, 'pickup_longitude' => 1.22,
        ]);
    }

    private function plan(string $audience, string $slug): SubscriptionPlan
    {
        return SubscriptionPlan::where('audience', $audience)->where('slug', $slug)->firstOrFail();
    }

    public function test_plans_listing(): void
    {
        $this->getJson('/api/v1/subscriptions/plans?audience=merchant')
            ->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/v1/subscriptions/plans?audience=courier')
            ->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_first_subscription_gets_30_day_trial(): void
    {
        Sanctum::actingAs($this->merchant);
        $plan = $this->plan('merchant', 'pro');

        $response = $this->postJson('/api/v1/subscriptions', [
            'plan_id' => $plan->id, 'shop_id' => $this->shop->id,
        ])->assertCreated();

        $response->assertJsonPath('data.status', 'trialing')
            ->assertJsonPath('data.plan.name', 'Pro');

        $subscription = Subscription::firstOrFail();
        $this->assertSame('shop', $subscription->subscriber_type);
        $this->assertSame($this->shop->id, $subscription->subscriber_id);
        $this->assertTrue($subscription->trial_ends_at->isFuture());
        $this->assertSame(0, SubscriptionInvoice::count()); // essai : pas de facture
    }

    public function test_second_subscription_rejected_and_cancel(): void
    {
        Sanctum::actingAs($this->merchant);
        $plan = $this->plan('merchant', 'essentiel');
        $this->postJson('/api/v1/subscriptions', ['plan_id' => $plan->id, 'shop_id' => $this->shop->id])
            ->assertCreated();

        // Déjà abonné → refus.
        $this->postJson('/api/v1/subscriptions', ['plan_id' => $plan->id, 'shop_id' => $this->shop->id])
            ->assertStatus(422);

        $subscription = Subscription::firstOrFail();
        $this->postJson("/api/v1/subscriptions/{$subscription->id}/cancel")
            ->assertOk()->assertJsonPath('data.cancel_at_period_end', true);
    }

    public function test_downgrade_scheduled_upgrade_immediate(): void
    {
        Sanctum::actingAs($this->merchant);
        $pro = $this->plan('merchant', 'pro');
        $decouverte = $this->plan('merchant', 'decouverte');

        $this->postJson('/api/v1/subscriptions', ['plan_id' => $pro->id, 'shop_id' => $this->shop->id])
            ->assertCreated();
        $subscription = Subscription::firstOrFail();

        // Baisse → pending_plan_id, effet en fin de période.
        $this->postJson("/api/v1/subscriptions/{$subscription->id}/change", ['plan_id' => $decouverte->id])
            ->assertOk()->assertJsonPath('data.pending_plan_id', $decouverte->id);
        $this->assertSame($pro->id, $subscription->fresh()->plan_id);

        // Hausse → immédiate + facture payée (sandbox manual).
        $this->postJson("/api/v1/subscriptions/{$subscription->id}/change", ['plan_id' => $pro->id])
            ->assertOk();
        $this->assertSame($pro->id, $subscription->fresh()->plan_id);
    }

    public function test_free_tier_limits_products(): void
    {
        // Boutique sans abonnement → limites de l'offre gratuite (5 articles).
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-abo', 'is_active' => true]);
        for ($i = 0; $i < 5; $i++) {
            Product::create([
                'shop_id' => $this->shop->id, 'category_id' => $category->id,
                'title' => "Article {$i}", 'price_xof' => 1000,
                'status' => Product::STATUS_PUBLISHED, 'stock' => 1,
            ]);
        }

        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/shops/{$this->shop->id}/products", [
            'title' => 'Sixième article', 'price_xof' => 1000, 'status' => 'draft',
        ])->assertStatus(422);
    }

    public function test_process_due_expires_trial_and_renews(): void
    {
        Sanctum::actingAs($this->merchant);
        $plan = $this->plan('merchant', 'decouverte'); // trial 30 j, 1500 F
        $this->postJson('/api/v1/subscriptions', ['plan_id' => $plan->id, 'shop_id' => $this->shop->id])
            ->assertCreated();

        // Fin d'essai dépassée → facture de renouvellement (payée en sandbox).
        Subscription::firstOrFail()->update(['trial_ends_at' => now()->subDay()]);
        $this->artisan('subscriptions:process')->assertSuccessful();

        $subscription = Subscription::firstOrFail();
        $this->assertSame('active', $subscription->status);
        $this->assertSame(1, SubscriptionInvoice::where('status', 'paid')->count());
        $this->assertTrue($subscription->current_period_ends_at->isFuture());
    }

    public function test_courier_subscription_blocks_offers_when_expired(): void
    {
        $courierUser = User::factory()->create();
        $courier = Courier::create([
            'user_id' => $courierUser->id, 'status' => Courier::STATUS_ACTIVE,
            'vehicle_type' => 'moto',
        ]);

        $service = app(SubscriptionService::class);

        // Jamais abonné → accès libre.
        $this->assertTrue($service->courierCanReceiveOffers($courier));

        // Abonnement expiré → suspension des nouvelles offres.
        Subscription::create([
            'subscriber_type' => 'user', 'subscriber_id' => $courierUser->id,
            'plan_id' => $this->plan('courier', 'standard')->id,
            'status' => 'expired',
        ]);
        $this->assertFalse($service->courierCanReceiveOffers($courier->fresh()));
    }

    public function test_commission_rate_from_plan(): void
    {
        $service = app(SubscriptionService::class);

        // Sans abonnement → offre gratuite 12 %.
        $this->assertSame(12.0, $service->commissionRateForShop($this->shop->id));

        // Avec abonnement Pro → 3 %.
        Subscription::create([
            'subscriber_type' => 'shop', 'subscriber_id' => $this->shop->id,
            'plan_id' => $this->plan('merchant', 'pro')->id,
            'status' => 'active',
        ]);
        $this->assertSame(3.0, $service->commissionRateForShop($this->shop->id));
    }
}
