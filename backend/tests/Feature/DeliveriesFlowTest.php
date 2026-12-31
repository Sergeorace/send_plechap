<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Addresses\Models\City;
use App\Modules\Addresses\Models\Neighborhood;
use App\Modules\Couriers\Models\Courier;
use App\Modules\Couriers\Models\CourierAvailability;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryOffer;
use App\Modules\Deliveries\Models\GpsPosition;
use App\Modules\Deliveries\Models\Incident;
use App\Modules\Orders\Models\Order;
use App\Modules\Products\Models\Category;
use App\Modules\Shops\Models\Shop;
use Database\Seeders\GeoSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveriesFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $merchant;

    private User $courierUser;

    private User $customer;

    private User $otherMerchant;

    private Shop $shop;

    private Courier $courier;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(GeoSeeder::class);

        $this->merchant = User::factory()->create();
        $this->otherMerchant = User::factory()->create();
        $this->courierUser = User::factory()->create();
        $this->customer = User::factory()->create();
        $this->city = City::where('slug', 'lome')->firstOrFail();
        $hood = Neighborhood::where('city_id', $this->city->id)->firstOrFail();

        $category = Category::create(['name' => 'Mode', 'slug' => 'mode-'.uniqid(), 'is_active' => true]);

        $this->shop = Shop::create([
            'owner_id' => $this->merchant->id,
            'name' => 'Boutique Livraisons',
            'slug' => 'boutique-livraisons-'.uniqid(),
            'status' => Shop::STATUS_ACTIVE,
            'category_id' => $category->id,
            'pickup_city_id' => $this->city->id,
            'pickup_neighborhood_id' => $hood->id,
            'pickup_address' => 'Rue des Caps',
            'pickup_landmark' => 'Près du port',
            'pickup_latitude' => 6.13,
            'pickup_longitude' => 1.22,
        ]);

        // Livreur actif et en ligne, à côté de la boutique.
        $this->courier = Courier::create([
            'user_id' => $this->courierUser->id,
            'status' => Courier::STATUS_ACTIVE,
            'vehicle_type' => 'moto',
            'plate_number' => 'TM-1234',
            'rating_average' => 4.8,
            'acceptance_rate' => 90,
        ]);
        CourierAvailability::create([
            'courier_id' => $this->courier->id,
            'status' => 'online',
            'latitude' => 6.131,
            'longitude' => 1.221,
            'last_seen_at' => now(),
        ]);
    }

    private function makeOrder(): Order
    {
        return Order::create([
            'order_number' => 'PL-DLV-'.uniqid(),
            'user_id' => $this->customer->id,
            'shop_id' => $this->shop->id,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash_on_delivery',
            'subtotal_xof' => 10000,
            'delivery_fee_xof' => 1000,
            'total_xof' => 11000,
            'delivery_fee_payer' => 'customer',
            'delivery_address_snapshot' => [
                'landmark' => 'En face de la pharmacie',
                'details' => 'Rue de la Paix',
            ],
        ]);
    }

    private function merchantPayload(array $overrides = []): array
    {
        return array_merge([
            'order_id' => $this->makeOrder()->id,
            'assignment_mode' => 'auto',
            'dropoff_address' => 'Rue de la Paix',
            'dropoff_landmark' => 'En face de la pharmacie',
            'dropoff_latitude' => 6.14,
            'dropoff_longitude' => 1.23,
            'delivery_method' => 'standard',
            'fee_xof' => 1000,
            'cod_method' => 'cash',
            'cod_amount_xof' => 5000,
            'recipient_name' => 'Client Test',
            'recipient_phone' => '+22890000000',
        ], $overrides);
    }

    public function test_delivery_lifecycle_from_offer_to_delivered(): void
    {
        // 1. La boutique crée une livraison simple → attribution automatique.
        Sanctum::actingAs($this->merchant);
        $response = $this->postJson(
            "/api/v1/merchant/shops/{$this->shop->id}/deliveries",
            $this->merchantPayload()
        );
        $response->assertCreated();

        $delivery = Delivery::latest()->firstOrFail();
        $this->assertSame(Delivery::STATUS_OFFERED, $delivery->status);
        $this->assertSame(1, DeliveryOffer::where('delivery_id', $delivery->id)->count());
        $this->assertSame($this->courier->id, DeliveryOffer::first()->courier_id);

        // 2. Le livreur voit l'offre avec compte à rebours.
        Sanctum::actingAs($this->courierUser);
        $offers = $this->getJson('/api/v1/courier/offers')->assertOk();
        $offerId = $offers->json('data.0.id');
        $this->assertNotNull($offerId);
        $this->assertArrayHasKey('seconds_left', $offers->json('data.0'));

        // 3. Acceptation → assigned.
        $this->postJson("/api/v1/courier/offers/{$offerId}/accept")->assertOk()
            ->assertJsonPath('data.status', Delivery::STATUS_ASSIGNED);
        $this->assertSame($this->courier->id, $delivery->fresh()->courier_id);

        // 4. Cycle de vie : pickup → transit → arrived → delivered.
        foreach ([
            Delivery::STATUS_PICKED_UP,
            Delivery::STATUS_IN_TRANSIT,
            Delivery::STATUS_ARRIVED,
        ] as $status) {
            $this->postJson("/api/v1/courier/deliveries/{$delivery->id}/status", [
                'status' => $status,
                'latitude' => 6.14, 'longitude' => 1.23,
            ])->assertOk()->assertJsonPath('data.status', $status);
        }

        $this->postJson("/api/v1/courier/deliveries/{$delivery->id}/status", [
            'status' => Delivery::STATUS_DELIVERED,
            'handover_code' => 'AB12CD',
        ])->assertOk()->assertJsonPath('data.status', Delivery::STATUS_DELIVERED);

        $this->assertNotNull($delivery->fresh()->delivered_at);
        $this->assertSame(1, $this->courier->fresh()->completed_deliveries);
    }

    public function test_offer_decline_and_expiry(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/shops/{$this->shop->id}/deliveries", $this->merchantPayload())
            ->assertCreated();
        $delivery = Delivery::latest()->firstOrFail();

        // Le livreur refuse → plus de candidat → échec de la course.
        Sanctum::actingAs($this->courierUser);
        $offerId = DeliveryOffer::firstOrFail()->id;
        $this->postJson("/api/v1/courier/offers/{$offerId}/decline")->assertOk();

        $this->assertSame(Delivery::STATUS_FAILED, $delivery->fresh()->status);
    }

    public function test_expired_offers_command_triggers_next_round_or_failure(): void
    {
        // Deux livreurs : le premier laisse expirer, le second accepte.
        $courier2User = User::factory()->create();
        $courier2 = Courier::create([
            'user_id' => $courier2User->id, 'status' => Courier::STATUS_ACTIVE,
            'vehicle_type' => 'velo', 'rating_average' => 4.0,
        ]);
        CourierAvailability::create([
            'courier_id' => $courier2->id, 'status' => 'online',
            'latitude' => 6.132, 'longitude' => 1.222, 'last_seen_at' => now(),
        ]);

        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/shops/{$this->shop->id}/deliveries", $this->merchantPayload())
            ->assertCreated();
        $delivery = Delivery::latest()->firstOrFail();
        $this->assertSame(2, DeliveryOffer::where('delivery_id', $delivery->id)->count());

        // Force l'expiration de toutes les offres puis lance la commande.
        DeliveryOffer::query()->update(['expires_at' => now()->subMinute()]);
        $this->artisan('deliveries:process-offers')->assertSuccessful();

        // Vague 2 créée pour les livreurs non encore sollicités — ou échec si tous exclus.
        $delivery->refresh();
        $this->assertContains($delivery->status, [Delivery::STATUS_OFFERED, Delivery::STATUS_FAILED]);
    }

    public function test_manual_assignment_and_label(): void
    {
        // Attribution manuelle sans passer par les offres.
        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/shops/{$this->shop->id}/deliveries",
            $this->merchantPayload(['assignment_mode' => 'manual', 'courier_id' => $this->courier->id]))
            ->assertCreated()
            ->assertJsonPath('data.status', Delivery::STATUS_ASSIGNED)
            ->assertJsonPath('data.courier.id', $this->courier->id);

        $delivery = Delivery::latest()->firstOrFail();

        $this->getJson("/api/v1/merchant/deliveries/{$delivery->id}/label")
            ->assertOk()
            ->assertJsonPath('data.tracking_number', $delivery->tracking_number)
            ->assertJsonStructure(['data' => ['short_code', 'tracking_url', 'qr_payload']]);
    }

    public function test_access_control_other_merchant_denied(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/shops/{$this->shop->id}/deliveries", $this->merchantPayload())
            ->assertCreated();
        $delivery = Delivery::latest()->firstOrFail();

        Sanctum::actingAs($this->otherMerchant);
        $this->getJson("/api/v1/merchant/deliveries/{$delivery->id}")->assertForbidden();
        $this->getJson("/api/v1/merchant/shops/{$this->shop->id}/deliveries")->assertForbidden();
    }

    public function test_courier_requires_active_profile_for_availability(): void
    {
        $pendingUser = User::factory()->create();
        Courier::create(['user_id' => $pendingUser->id, 'status' => Courier::STATUS_PENDING]);

        Sanctum::actingAs($pendingUser);
        $this->postJson('/api/v1/courier/availability', ['status' => 'online'])->assertForbidden();

        Sanctum::actingAs($this->courierUser);
        $this->postJson('/api/v1/courier/availability', [
            'status' => 'on_break', 'latitude' => 6.13, 'longitude' => 1.22,
        ])->assertOk()->assertJsonPath('data.status', 'on_break');
    }

    public function test_gps_ping_broadcasts_and_tracks_delivery(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/shops/{$this->shop->id}/deliveries",
            $this->merchantPayload(['assignment_mode' => 'manual', 'courier_id' => $this->courier->id]))
            ->assertCreated();
        $delivery = Delivery::latest()->firstOrFail();

        Sanctum::actingAs($this->courierUser);
        $this->postJson('/api/v1/courier/location', [
            'latitude' => 6.135, 'longitude' => 1.225,
            'delivery_id' => $delivery->id, 'speed' => 4.5,
        ])->assertOk();

        $position = GpsPosition::latest()->firstOrFail();
        $this->assertSame($delivery->id, $position->delivery_id);
        $this->assertSame($this->courier->id, $position->courier_id);

        // Le suivi public expose la position pendant la mission.
        $this->getJson("/api/v1/track/{$delivery->tracking_number}")
            ->assertOk()
            ->assertJsonPath('data.status', Delivery::STATUS_ASSIGNED)
            ->assertJsonPath('data.position.latitude', 6.135);
    }

    public function test_failed_delivery_can_be_rescheduled(): void
    {
        $client = User::factory()->create();
        $order = Order::create([
            'order_number' => 'PL-RESCHED-1',
            'user_id' => $client->id,
            'shop_id' => $this->shop->id,
            'status' => Order::STATUS_CONFIRMED,
            'payment_status' => 'unpaid',
            'payment_method' => 'cash_on_delivery',
            'subtotal_xof' => 10000,
            'delivery_fee_xof' => 1000,
            'total_xof' => 11000,
            'delivery_fee_payer' => 'customer',
            'delivery_address_snapshot' => [],
        ]);

        $delivery = Delivery::create([
            'tracking_number' => 'TRK-RESCHED-1',
            'order_id' => $order->id,
            'shop_id' => $this->shop->id,
            'client_id' => $client->id,
            'status' => Delivery::STATUS_FAILED,
            'attempt_no' => 1,
            'dropoff_address' => 'Rue de la Paix',
            'dropoff_latitude' => 6.14,
            'dropoff_longitude' => 1.23,
        ]);

        Sanctum::actingAs($this->merchant);
        $response = $this->postJson("/api/v1/merchant/deliveries/{$delivery->id}/reschedule", [
            'scheduled_at' => now()->addDay()->toIso8601String(),
            'delivery_slot' => 'morning',
        ])->assertOk();

        $this->assertSame(2, (int) $response->json('data.attempt_no'));
        $this->assertSame(Delivery::STATUS_PENDING, $response->json('data.status'));
        $this->assertSame('morning', $response->json('data.delivery_slot'));
        $this->assertSame(1, $delivery->statusHistories()->where('status', Delivery::STATUS_PENDING)->count());
    }

    public function test_gps_suspicious_flag_and_nearby_client_notification(): void
    {
        Sanctum::actingAs($this->merchant);
        $this->postJson("/api/v1/merchant/shops/{$this->shop->id}/deliveries",
            $this->merchantPayload(['assignment_mode' => 'manual', 'courier_id' => $this->courier->id]))
            ->assertCreated();
        $delivery = Delivery::latest()->firstOrFail();
        $delivery->update([
            'status' => Delivery::STATUS_IN_TRANSIT,
            'dropoff_latitude' => 6.14,
            'dropoff_longitude' => 1.23,
        ]);

        Sanctum::actingAs($this->courierUser);

        $this->postJson('/api/v1/courier/location', [
            'latitude' => 6.1395, 'longitude' => 1.2295, 'delivery_id' => $delivery->id,
        ])->assertOk();

        $nearby = $this->getJson("/api/v1/track/{$delivery->tracking_number}")->assertOk();
        $this->assertDatabaseHas('notifications', ['type' => 'delivery_nearby']);

        $jump = $this->postJson('/api/v1/courier/location', [
            'latitude' => 7.5, 'longitude' => 1.22, 'delivery_id' => $delivery->id,
        ])->assertOk();
        $this->assertTrue((bool) $jump->json('data.suspicious'));
        $this->assertSame('vitesse_impossible', $jump->json('data.reason'));
        $this->assertDatabaseHas('gps_positions', ['is_suspicious' => 1]);
    }

    public function test_courier_incident_report(): void
    {
        Sanctum::actingAs($this->courierUser);
        $this->postJson('/api/v1/courier/incidents', [
            'type' => Incident::TYPE_CLIENT_ABSENT,
            'description' => 'Personne à l\'adresse après 2 appels',
            'latitude' => 6.14, 'longitude' => 1.23,
        ])->assertCreated()->assertJsonPath('data.type', Incident::TYPE_CLIENT_ABSENT);

        $this->assertSame(1, Incident::count());
    }

    public function test_public_courier_directory_respects_consent(): void
    {
        // Sans consentement → absent de l'annuaire.
        $this->getJson('/api/v1/couriers/available')->assertOk()
            ->assertJsonCount(0, 'data.data');

        $this->courier->update(['public_listing_consent' => true]);
        $this->getJson('/api/v1/couriers/available')->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.vehicle_type', 'moto');
    }

    public function test_courier_application_with_documents(): void
    {
        Storage::fake('local');
        $newUser = User::factory()->create();

        Sanctum::actingAs($newUser);
        $this->postJson('/api/v1/courier/apply', [
            'vehicle_type' => 'moto',
            'plate_number' => 'TM-9999',
            'documents' => [
                ['type' => 'id_card', 'file' => UploadedFile::fake()->image('id.jpg')],
                ['type' => 'license', 'file' => UploadedFile::fake()->image('licence.jpg')],
            ],
        ])->assertCreated()->assertJsonPath('data.status', Courier::STATUS_PENDING);

        $courier = Courier::where('user_id', $newUser->id)->firstOrFail();
        $this->assertSame(2, $courier->documents()->count());
    }
}
