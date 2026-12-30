<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Boutiques (BOU) — boutiques, employés, horaires, paramètres, points relais
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable(); // FK ajoutée après categories
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo_path')->nullable();
            $table->string('banner_path')->nullable();
            $table->text('description')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            // Adresse de retrait
            $table->string('pickup_address')->nullable();
            $table->string('pickup_landmark')->nullable();
            $table->foreignId('pickup_city_id')->nullable();
            $table->foreignId('pickup_neighborhood_id')->nullable();
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('pending'); // pending, active, suspended, temporarily_closed
            $table->boolean('is_verified')->default(false); // badge boutique vérifiée (CNF)
            $table->timestamp('verified_at')->nullable();
            $table->json('social_links')->nullable();
            $table->json('theme')->nullable(); // personnalisation couleurs
            $table->string('welcome_message')->nullable();
            $table->unsignedInteger('visit_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'slug']);
        });

        Schema::create('shop_employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('position', 60)->default('employee'); // manager, employee
            $table->json('permissions')->nullable(); // droits granulaires (publish, prepare_orders…)
            $table->string('status', 20)->default('active'); // invited, active, suspended
            $table->timestamps();
            $table->unique(['shop_id', 'user_id']);
        });

        Schema::create('shop_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = dimanche … 6 = samedi
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
            $table->unique(['shop_id', 'day_of_week']);
        });

        Schema::create('shop_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('accepted_payments')->default('[]'); // tmoney, flooz, cash, card
            $table->string('delivery_fee_payer', 10)->default('customer'); // customer, merchant, split
            $table->unsignedInteger('free_delivery_threshold_xof')->nullable();
            $table->text('return_policy')->nullable();
            $table->json('service_zones')->nullable(); // zones desservies (ids ou noms)
            $table->json('private_couriers')->nullable(); // livreurs privés invités
            $table->boolean('whatsapp_orders_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('relay_points', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('address')->nullable();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('neighborhood_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('capacity')->default(0); // colis max
            $table->json('opening_hours')->nullable();
            $table->unsignedInteger('commission_xof')->default(0);
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE shops ADD COLUMN IF NOT EXISTS pickup_geom geography(Point, 4326)');
            DB::statement('ALTER TABLE relay_points ADD COLUMN IF NOT EXISTS geom geography(Point, 4326)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('relay_points');
        Schema::dropIfExists('shop_settings');
        Schema::dropIfExists('shop_hours');
        Schema::dropIfExists('shop_employees');
        Schema::dropIfExists('shops');
    }
};
