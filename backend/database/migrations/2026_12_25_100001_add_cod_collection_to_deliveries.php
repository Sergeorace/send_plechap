<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            // Encaissement à la livraison (PAI-04) : montant réellement collecté.
            $table->unsignedBigInteger('collected_amount_xof')->nullable()->after('cod_amount_xof');
            $table->string('collected_method', 20)->nullable()->after('collected_amount_xof');
            $table->timestamp('cod_collected_at')->nullable()->after('collected_method');
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn(['collected_amount_xof', 'collected_method', 'cod_collected_at']);
        });
    }
};
