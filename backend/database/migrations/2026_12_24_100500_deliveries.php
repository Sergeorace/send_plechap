<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Livraison et attribution (LIV) + Application livreur (LVR) —
| livraisons, offres de course, livreurs, documents, disponibilités,
| positions GPS, preuves, incidents
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // pending, active, suspended
            $table->string('vehicle_type', 30)->nullable(); // moto, velo, car
            $table->string('plate_number', 20)->nullable();
            $table->string('brand_model')->nullable();
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->decimal('acceptance_rate', 5, 2)->default(100); // %
            $table->unsignedInteger('completed_deliveries')->default(0);
            $table->json('preferred_zones')->nullable();
            $table->json('service_zones')->nullable();
            $table->boolean('public_listing_consent')->default(false); // affichage public (VIT)
            $table->boolean('data_saver_mode')->default(false);
            $table->json('reliability_score')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('courier_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30); // id_card, selfie, license, vehicle_registration, insurance
            $table->string('file_path'); // stockage privé
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('courier_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 15)->default('offline'); // online, offline, on_break
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 30)->unique(); // code de suivi public
            $table->string('short_code', 10)->nullable()->unique(); // code court pour suivi sans compte
            // Une livraison n'existe jamais sans commande (règle métier LIV).
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('standard'); // standard, express, simple
            $table->string('status', 25)->default('pending')->index();
            // pending, offered, assigned, accepted_by_courier, picked_up, in_transit,
            // arrived, delivered, failed, cancelled, returned
            $table->string('assignment_mode', 20)->default('auto'); // auto, manual, private, partner
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
            // Retrait
            $table->string('pickup_address')->nullable();
            $table->string('pickup_landmark')->nullable();
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            // Livraison
            $table->string('dropoff_address')->nullable();
            $table->string('dropoff_landmark')->nullable();
            $table->text('dropoff_details')->nullable();
            $table->decimal('dropoff_latitude', 10, 7)->nullable();
            $table->decimal('dropoff_longitude', 10, 7)->nullable();
            $table->string('dropoff_place_code', 30)->nullable();
            $table->string('delivery_slot', 30)->nullable();
            $table->string('delivery_method', 20)->default('standard'); // standard, express
            $table->unsignedBigInteger('fee_xof')->default(0);
            $table->string('fee_payer', 10)->default('customer');
            $table->string('cod_method', 20)->nullable(); // cash, tmoney, flooz — montant à encaisser
            $table->unsignedBigInteger('cod_amount_xof')->nullable();
            $table->string('instructions')->nullable(); // consignes
            $table->string('recipient_name')->nullable(); // livraison à un tiers autorisé
            $table->string('recipient_phone', 20)->nullable();
            $table->foreignId('relay_point_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['courier_id', 'status']);
            $table->index(['client_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('delivery_id')->references('id')->on('deliveries')->nullOnDelete();
        });

        Schema::create('delivery_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['delivery_id', 'created_at']);
        });

        Schema::create('delivery_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('round')->default(1); // vague d'attribution
            $table->decimal('score', 6, 2)->nullable(); // score d'attribution 0-100
            $table->string('status', 15)->default('offered'); // offered, accepted, declined, expired
            $table->timestamp('offered_at');
            $table->timestamp('expires_at'); // compte à rebours 60 s
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['courier_id', 'status']);
            $table->index(['delivery_id', 'round']);
        });

        Schema::create('gps_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy_meters', 8, 2)->nullable();
            $table->decimal('speed_mps', 6, 2)->nullable();
            $table->decimal('heading', 5, 2)->nullable();
            $table->timestamp('recorded_at')->index();
            $table->timestamps();
            $table->index(['delivery_id', 'recorded_at']);
        });

        Schema::create('delivery_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // pickup_photo, dropoff_photo, signature, call_confirmation
            $table->string('file_path')->nullable(); // stockage privé
            $table->string('handover_code', 4)->nullable(); // code de remise vérifié
            $table->boolean('code_verified')->default(false);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('distance_to_target_meters', 8, 2)->nullable(); // géofence 150 m
            $table->boolean('geo_derogation')->default(false);
            $table->text('geo_derogation_reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30); // client_unreachable, address_not_found, client_absent,
            // parcel_refused, parcel_damaged, payment_refused, security_incident, sos, other
            $table->text('description')->nullable();
            $table->json('photos')->nullable();
            $table->json('contact_attempts')->nullable(); // tentatives d'appel
            $table->string('status', 20)->default('open'); // open, in_progress, resolved, closed
            $table->string('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'type']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['courier_availabilities', 'deliveries', 'gps_positions'] as $geoTable) {
                $cols = $geoTable === 'deliveries'
                    ? ['pickup_latitude', 'pickup_longitude', 'dropoff_latitude', 'dropoff_longitude']
                    : ['latitude', 'longitude'];
                // Points multiples pour deliveries : on stocke les deux points en colonnes dédiées.
                DB::statement("ALTER TABLE {$geoTable} ADD COLUMN IF NOT EXISTS geom geography(Point, 4326)");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('delivery_proofs');
        Schema::dropIfExists('gps_positions');
        Schema::dropIfExists('delivery_offers');
        Schema::dropIfExists('delivery_status_histories');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['delivery_id']);
        });
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('courier_availabilities');
        Schema::dropIfExists('courier_documents');
        Schema::dropIfExists('couriers');
    }
};
