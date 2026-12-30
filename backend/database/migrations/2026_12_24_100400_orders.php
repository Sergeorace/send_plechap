<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Panier et commande (CMD) — paniers persistants (compte ou invité),
| commandes multi-boutiques, lignes, historique de statuts
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('guest_token', 64)->nullable()->unique();
            $table->string('status', 20)->default('active'); // active, converted, abandoned
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_xof'); // snapshot prix au moment de l'ajout
            $table->timestamps();
            $table->unique(['cart_id', 'product_id', 'variant_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique(); // ex. PC-2026-000123
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_phone', 20)->nullable(); // commande invité
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->json('delivery_address_snapshot')->nullable();
            $table->foreignId('delivery_id')->nullable(); // liaison ajoutée après deliveries
            $table->string('status', 25)->default('pending_merchant')->index();
            // pending_merchant, confirmed, rejected, preparing, ready, picked_up,
            // in_transit, delivered, cancelled, failed, returned
            $table->string('payment_method', 20)->default('cash_on_delivery'); // tmoney, flooz, card, cash_on_delivery, paid_offline
            $table->string('payment_status', 20)->default('unpaid'); // unpaid, pending, paid, refunded, failed
            $table->unsignedBigInteger('subtotal_xof')->default(0);
            $table->unsignedBigInteger('delivery_fee_xof')->default(0);
            $table->unsignedBigInteger('discount_xof')->default(0);
            $table->unsignedBigInteger('total_xof')->default(0);
            $table->string('currency', 3)->default('XOF');
            $table->string('delivery_slot', 30)->nullable(); // morning, afternoon, evening, exact
            $table->string('delivery_method', 20)->default('standard'); // standard, express
            $table->string('delivery_fee_payer', 10)->default('customer');
            $table->string('promo_code')->nullable();
            $table->string('notes')->nullable();
            $table->string('source', 20)->default('app'); // app, web, manual, whatsapp
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamp('merchant_confirm_deadline')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['shop_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('title'); // snapshot
            $table->json('variant_snapshot')->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price_xof');
            $table->unsignedBigInteger('total_xof');
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 20)->nullable(); // client, merchant, courier, admin, system
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
