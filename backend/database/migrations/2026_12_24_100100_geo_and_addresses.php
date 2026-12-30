<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Adresses et localisation locale (ADR) — villes, quartiers, repères,
| zones de livraison, tarifs, carnet d'adresses
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('region')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('neighborhoods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['city_id', 'slug']);
        });

        Schema::create('landmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('neighborhood_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('type', 40)->default('other'); // market, school, station, church, hospital...
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('boundary')->nullable(); // GeoJSON polygon
            $table->decimal('center_latitude', 10, 7)->nullable();
            $table->decimal('center_longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_meters')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('delivery_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete(); // tarif spécifique boutique
            $table->string('method', 20)->default('standard'); // standard, express
            $table->unsignedInteger('fee_xof'); // FCFA
            $table->unsignedInteger('free_delivery_threshold_xof')->nullable();
            $table->string('fee_payer', 10)->default('customer'); // customer, merchant, split
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['zone_id', 'shop_id', 'method']);
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('label', 40)->default('home'); // home, work, other
            $table->foreignId('city_id')->constrained();
            $table->foreignId('neighborhood_id')->nullable()->constrained()->nullOnDelete();
            $table->string('landmark', 150)->nullable(); // repère principal
            $table->text('details')->nullable(); // précisions : portail, étage…
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('place_code', 30)->nullable()->index(); // code court type Plus Code
            $table->boolean('position_confirmed')->default(false);
            $table->string('voice_note_path')->nullable();
            $table->string('facade_photo_path')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'is_default']);
        });

        // Colonne géographique PostGIS (production) — ignorée sous SQLite.
        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['landmarks', 'zones', 'addresses'] as $geoTable) {
                DB::statement("ALTER TABLE {$geoTable} ADD COLUMN IF NOT EXISTS geom geography(Point, 4326)");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('delivery_tariffs');
        Schema::dropIfExists('zones');
        Schema::dropIfExists('landmarks');
        Schema::dropIfExists('neighborhoods');
        Schema::dropIfExists('cities');
    }
};
