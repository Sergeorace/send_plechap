<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\Address;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Addresses\Models\Zone;
use App\Modules\Administration\Models\Banner;
use App\Modules\Administration\Models\FeatureFlag;
use App\Modules\Administration\Models\InfoPage;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Models\CourierAvailability;
use App\Modules\Couriers\Models\CourierDocument;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Services\DeliveryService;
use App\Modules\Notifications\Models\AppNotification;
use App\Modules\Notifications\Models\MessageTemplate;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Products\Models\Product;
use App\Modules\Reviews\Models\BlacklistEntry;
use App\Modules\Reviews\Models\Review;
use App\Modules\Shops\Models\Shop;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Support\Models\Report;
use App\Modules\Support\Models\SupportTicket;
use App\Modules\Users\Models\AuditLog;
use App\Modules\Users\Models\Role;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SubscriptionPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommsTrustAdminFlowTest extends TestCase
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
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-cta', 'is_active' => true]);

        $this->shop = Shop::create([
            'owner_id' => $this->merchant->id, 'name' => 'Shop CTA', 'slug' => 'shop-cta',
            'status' => Shop::STATUS_ACTIVE,
            'pickup_city_id' => $city->id, 'pickup_neighborhood_id' => $hood->id,
            'pickup_latitude' => 6.13, 'pickup_longitude' => 1.22,
        ]);
        $this->product = Product::create([
            'shop_id' => $this->shop->id, 'category_id' => $category->id,
            'title' => 'Produit CTA', 'price_xof' => 5000,
            'status' => Product::STATUS_PUBLISHED, 'stock' => 10,
        ]);
        $this->address = Address::create([
            'user_id' => $this->customer->id, 'label' => 'home',
            'city_id' => $city->id, 'neighborhood_id' => $hood->id,
            'landmark' => 'Repère', 'latitude' => 6.14, 'longitude' => 1.23,
            'position_confirmed' => true, 'is_default' => true,
        ]);
    }

    private function deliveredOrder(): Order
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $this->product->id, 'quantity' => 1])->assertOk();
        $this->postJson('/api/v1/orders/checkout', [
            'address_id' => $this->address->id, 'payment_method' => 'cash_on_delivery',
        ])->assertCreated();
        $order = Order::latest()->firstOrFail();

        // Livreur en ligne AVANT la confirmation : sinon l'attribution échoue.
        $courierUser = User::factory()->create();
        $courier = Courier::create([
            'user_id' => $courierUser->id, 'status' => Courier::STATUS_ACTIVE, 'vehicle_type' => 'moto',
        ]);
        CourierAvailability::create([
            'courier_id' => $courier->id, 'status' => 'online',
            'latitude' => 6.131, 'longitude' => 1.221, 'last_seen_at' => now(),
        ]);

        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/orders/{$order->id}/confirm")->assertOk();

        $delivery = Delivery::where('order_id', $order->id)->firstOrFail();
        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/deliveries/{$delivery->id}/assign", [
            'courier_id' => $courier->id,
        ])->assertOk();

        $service = app(DeliveryService::class);
        foreach ([Delivery::STATUS_PICKED_UP, Delivery::STATUS_IN_TRANSIT, Delivery::STATUS_ARRIVED, Delivery::STATUS_DELIVERED] as $status) {
            $service->transition($delivery->fresh(), $status, $courierUser->id, 'courier');
        }

        return $order->fresh();
    }

    // ---------------- COM : notifications ----------------

    public function test_order_confirmation_creates_notification_and_preferences_work(): void
    {
        $order = $this->deliveredOrder();

        // La confirmation a notifié le client (in_app toujours conservé).
        $notif = AppNotification::where('user_id', $this->customer->id)->where('type', 'order_confirmed')->first();
        $this->assertNotNull($notif);
        $this->assertSame('in_app', $notif->channel);

        // Centre de notifications : liste + marquage lu.
        Sanctum::actingAs($this->customer);
        $types = collect($this->getJson('/api/v1/notifications')->assertOk()->json('data.data'))->pluck('type');
        $this->assertContains('order_confirmed', $types);
        $this->postJson("/api/v1/notifications/{$notif->id}/read")->assertOk();
        $this->assertNotNull($notif->fresh()->read_at);

        // Préférences : désactiver les SMS pour les commandes.
        $this->putJson('/api/v1/notifications/preferences', [
            'preferences' => ['orders' => ['in_app']],
        ])->assertOk()->assertJsonPath('data.orders.0', 'in_app');

        // Les notifications de livraison ont aussi été émises.
        $this->assertGreaterThan(0, AppNotification::where('user_id', $this->customer->id)
            ->where('type', 'like', 'delivery_%')->count());
    }

    // ---------------- EVA : avis ----------------

    public function test_delivered_order_can_be_reviewed_and_is_public(): void
    {
        $order = $this->deliveredOrder();

        Sanctum::actingAs($this->customer);
        $response = $this->postJson("/api/v1/orders/{$order->id}/reviews", [
            'delivery_rating' => 5,
            'delivery_criteria' => ['punctuality' => 5, 'package_state' => 4],
            'delivery_comment' => 'Très bon service',
            'product_id' => $this->product->id,
            'product_rating' => 4,
            'shop_rating' => 5,
        ]);
        $response->assertCreated();
        $this->assertCount(3, $response->json('data.reviews'));

        // Achat vérifié sur la note livraison.
        $deliveryReview = Review::where('delivery_id', $order->delivery_id)->firstOrFail();
        $this->assertTrue((bool) $deliveryReview->verified_purchase);

        // Double notation refusée.
        $this->postJson("/api/v1/orders/{$order->id}/reviews", ['delivery_rating' => 3])
            ->assertStatus(422);

        // Avis publics boutique + article.
        $this->getJson("/api/v1/shops/{$this->shop->id}/reviews")->assertOk()
            ->assertJsonPath('data.stats.count', 1)->assertJsonPath('data.stats.average', 5);
        $this->getJson("/api/v1/products/{$this->product->id}/reviews")->assertOk()
            ->assertJsonPath('data.stats.count', 1);

        // Réponse du commerçant.
        Sanctum::actingAs($this->merchant);
        $shopReview = Review::where('shop_id', $this->shop->id)->firstOrFail();
        $this->postJson("/api/v1/reviews/{$shopReview->id}/reply", ['reply' => 'Merci !'])
            ->assertOk()->assertJsonPath('data.merchant_reply', 'Merci !');
    }

    public function test_review_requires_delivered_order_and_admin_moderates(): void
    {
        // Commande non livrée : refus.
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/cart/items', ['product_id' => $this->product->id, 'quantity' => 1])->assertOk();
        $this->postJson('/api/v1/orders/checkout', [
            'address_id' => $this->address->id, 'payment_method' => 'cash_on_delivery',
        ])->assertCreated();
        $pending = Order::latest()->firstOrFail();

        $this->postJson("/api/v1/orders/{$pending->id}/reviews", ['delivery_rating' => 5])
            ->assertStatus(422);

        // Modération admin : masquer un avis.
        $order = $this->deliveredOrder();
        Sanctum::actingAs($this->customer);
        $this->postJson("/api/v1/orders/{$order->id}/reviews", ['delivery_rating' => 1, 'delivery_comment' => 'arnaque'])->assertCreated();

        Sanctum::actingAs($this->admin);
        $review = Review::where('delivery_id', $order->delivery_id)->firstOrFail();
        $this->postJson("/api/v1/admin/reviews/{$review->id}/moderate", ['status' => 'hidden'])->assertOk();
        $this->assertSame('hidden', $review->fresh()->status);
    }

    // ---------------- SUP : support & signalements ----------------

    public function test_support_faq_tickets_and_admin_queue(): void
    {
        // FAQ publique par profil.
        $this->getJson('/api/v1/support/faq?profile=client')->assertOk()
            ->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/support/contact')->assertOk()->assertJsonStructure(['data' => ['phone', 'whatsapp']]);

        // Ticket client.
        Sanctum::actingAs($this->customer);
        $created = $this->postJson('/api/v1/support/tickets', [
            'category' => 'order', 'subject' => 'Colis non reçu', 'description' => 'Ma commande n’est pas arrivée.',
        ]);
        $created->assertCreated();
        $ticketId = $created->json('data.id');

        $this->getJson('/api/v1/support/tickets')->assertOk()->assertJsonCount(1, 'data.data');
        $this->postJson("/api/v1/support/tickets/{$ticketId}/messages", ['body' => 'Précision : adresse X'])->assertCreated();

        // Un autre client ne voit pas le ticket.
        $other = User::factory()->create();
        Sanctum::actingAs($other);
        $this->getJson("/api/v1/support/tickets/{$ticketId}")->assertForbidden();

        // File admin : affectation, réponse, clôture.
        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/admin/support/tickets?status=open')->assertOk();
        $this->postJson("/api/v1/admin/support/tickets/{$ticketId}/assign", ['assignee_id' => $this->admin->id])->assertOk();
        $this->postJson("/api/v1/admin/support/tickets/{$ticketId}/reply", ['body' => 'Nous vérifions.'])->assertCreated();
        $this->postJson("/api/v1/admin/support/tickets/{$ticketId}/close")->assertOk();
        $this->assertSame('resolved', SupportTicket::findOrFail($ticketId)->status);
    }

    public function test_abuse_report_flows_to_moderation(): void
    {
        Sanctum::actingAs($this->customer);
        $this->postJson('/api/v1/reports', [
            'target_type' => 'shop', 'target_id' => $this->shop->id,
            'reason' => 'Contenu frauduleux', 'description' => 'Prix trompeurs',
        ])->assertCreated();

        // Doublon refusé.
        $this->postJson('/api/v1/reports', [
            'target_type' => 'shop', 'target_id' => $this->shop->id, 'reason' => 'Encore',
        ])->assertStatus(422);

        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/admin/reports?status=pending')->assertOk()->assertJsonCount(1, 'data.data');
        $reportId = Report::firstOrFail()->id;
        $this->postJson("/api/v1/admin/reports/{$reportId}/resolve", ['status' => 'actioned', 'resolution' => 'Boutique suspendue'])->assertOk();
    }

    // ---------------- RAP : rapports ----------------

    public function test_merchant_courier_and_admin_reports(): void
    {
        $order = $this->deliveredOrder();

        // Commerçant : tableau de bord + export CSV.
        Sanctum::actingAs($this->merchant);
        $report = $this->getJson("/api/v1/merchant/shops/{$this->shop->id}/reports?from=2020-01-01&to=2030-01-01");
        $report->assertOk()
            ->assertJsonPath('data.orders_total', 1)
            ->assertJsonPath('data.revenue_xof', $order->subtotal_xof + $order->delivery_fee_xof)
            ->assertJsonPath('data.success_rate', 100);

        $csv = $this->get("/api/v1/merchant/shops/{$this->shop->id}/reports/orders.csv?from=2020-01-01&to=2030-01-01");
        $csv->assertOk();
        $this->assertStringContainsString($order->order_number, $csv->streamedContent());

        // Commerçant étranger : 403.
        $stranger = User::factory()->create();
        Sanctum::actingAs($stranger);
        $this->getJson("/api/v1/merchant/shops/{$this->shop->id}/reports")->assertForbidden();

        // Livreur : ses stats du jour.
        $courier = Courier::whereHas('user', fn ($q) => $q->where('id', '!=', $this->customer->id))->latest()->first();
        if ($courier) {
            Sanctum::actingAs($courier->user);
            $this->getJson('/api/v1/courier/reports')->assertOk()
                ->assertJsonStructure(['data' => ['today', 'period_deliveries', 'acceptance_rate']]);
        }

        // Admin : vue d'ensemble.
        Sanctum::actingAs($this->admin);
        $this->getJson('/api/v1/admin/reports/overview')->assertOk()
            ->assertJsonPath('data.orders.total', 1)
            ->assertJsonPath('data.deliveries.delivered', 1);
    }

    // ---------------- ADM : administration ----------------

    public function test_admin_manages_users_shops_couriers_and_content(): void
    {
        Sanctum::actingAs($this->admin);

        // Utilisateurs : suspension + audit.
        $this->getJson('/api/v1/admin/users?q='.urlencode($this->customer->name))->assertOk();
        $this->postJson("/api/v1/admin/users/{$this->customer->id}/status", ['status' => 'suspended'])->assertOk();
        $this->assertSame('suspended', $this->customer->fresh()->status);
        $this->assertSame(0, $this->customer->tokens()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.suspended']);

        // Boutique : validation / suspension.
        $pendingOwner = User::factory()->create();
        $pending = Shop::create(['owner_id' => $pendingOwner->id, 'name' => 'En attente', 'slug' => 'en-attente-'.uniqid(), 'status' => 'pending']);
        $this->getJson('/api/v1/admin/shops?status=pending')->assertOk()->assertJsonCount(1, 'data.data');
        $this->postJson("/api/v1/admin/shops/{$pending->id}/status", ['status' => 'active'])->assertOk();

        // Livreur : validation + dossier.
        $courierUser = User::factory()->create();
        $courier = Courier::create(['user_id' => $courierUser->id, 'status' => 'pending', 'vehicle_type' => 'velo']);
        $doc = CourierDocument::create(['courier_id' => $courier->id, 'type' => 'license', 'file_path' => 'docs/x.jpg', 'status' => 'pending']);
        $this->postJson("/api/v1/admin/couriers/{$courier->id}/status", ['status' => 'active'])->assertOk();
        $this->postJson("/api/v1/admin/courier-documents/{$doc->id}/review", ['status' => 'approved'])->assertOk();

        // Contenu : catégorie, bannière, page, modèle.
        $this->postJson('/api/v1/admin/categories', ['name' => 'Électronique'])->assertCreated();
        $this->postJson('/api/v1/admin/banners', ['title' => 'Promo', 'position' => 'home_hero'])->assertCreated();
        $this->assertSame(1, Banner::count());
        $this->postJson('/api/v1/admin/info-pages', ['slug' => 'livraison', 'title' => 'Livraison', 'content' => 'Infos'])->assertCreated();
        $this->assertSame(1, InfoPage::count());
        $this->postJson('/api/v1/admin/message-templates', [
            'key' => 'order_confirmed', 'channel' => 'push', 'body' => 'Commande {order_number} confirmée',
        ])->assertCreated();
        $this->assertSame(1, MessageTemplate::count());
    }

    public function test_admin_manages_config_blacklist_versions_and_flags(): void
    {
        Sanctum::actingAs($this->admin);

        // Zone + tarif.
        $city = City::where('slug', 'lome')->firstOrFail();
        $zone = Zone::create([
            'city_id' => $city->id, 'name' => 'Zone Test', 'slug' => 'zone-test', 'is_active' => true,
        ]);
        $this->postJson('/api/v1/admin/tariffs', [
            'zone_id' => $zone->id, 'method' => 'standard', 'fee_xof' => 1000, 'fee_payer' => 'client',
        ])->assertCreated();
        $this->getJson('/api/v1/admin/zones')->assertOk();

        // Plan d'abonnement upsert.
        $plan = SubscriptionPlan::where('audience', 'merchant')->firstOrFail();
        $this->patchJson("/api/v1/admin/subscription-plans/{$plan->id}", ['price_xof' => 9999])->assertOk();
        $this->assertSame(9999, $plan->fresh()->price_xof);

        // Liste noire : ban → suspension, puis levée.
        $target = User::factory()->create();
        $entry = BlacklistEntry::create([
            'user_id' => $target->id, 'type' => 'ban', 'reason' => 'Fraude',
            'status' => 'active', 'created_by' => $this->admin->id,
        ]);
        $this->postJson('/api/v1/admin/blacklist', [
            'user_id' => $target->id, 'type' => 'ban', 'reason' => 'Fraude',
        ])->assertCreated();
        $this->assertSame('suspended', $target->fresh()->status);
        $this->postJson("/api/v1/admin/blacklist/{$entry->id}/lift")->assertOk();

        // Versions + feature flags.
        $this->postJson('/api/v1/admin/app-versions', [
            'platform' => 'android', 'min_version' => '1.0.0', 'latest_version' => '1.1.0',
        ])->assertCreated();
        $this->getJson('/api/v1/admin/app-versions')->assertOk();
        $this->postJson('/api/v1/admin/feature-flags', [
            'key' => 'cod_enabled', 'enabled' => true,
        ])->assertCreated();
        $this->assertTrue(FeatureFlag::where('key', 'cod_enabled')->firstOrFail()->enabled);

        // Journal d'audit accessible.
        $this->assertGreaterThan(0, AuditLog::count());
        $this->getJson('/api/v1/admin/audit-logs')->assertOk();
    }

    public function test_admin_endpoints_require_admin_role(): void
    {
        Sanctum::actingAs($this->customer);
        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->getJson('/api/v1/admin/reports/overview')->assertForbidden();
        $this->getJson('/api/v1/admin/support/tickets')->assertForbidden();
    }
}
