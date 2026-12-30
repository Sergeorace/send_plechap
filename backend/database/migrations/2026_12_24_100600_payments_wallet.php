<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Paiements, caisse et reversements (PAI) — paiements, webhooks,
| séquestre, portefeuilles, caisse livreur, reversements, commissions,
| remboursements, journal comptable en écritures équilibrées
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique(); // référence unique interne
            $table->string('provider', 20)->default('manual'); // tmoney, flooz, card, cash, manual
            $table->string('provider_reference')->nullable();
            $table->string('payable_type');
            $table->unsignedBigInteger('payable_id'); // order, subscription, remittance…
            $table->unsignedBigInteger('amount_xof');
            $table->string('currency', 3)->default('XOF');
            $table->string('status', 20)->default('pending')->index(); // pending, processing, succeeded, failed, expired, refunded
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->json('payload')->nullable(); // données provider / client
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->index(['payable_type', 'payable_id']);
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->string('event_id')->nullable();
            $table->string('event_type')->nullable();
            $table->text('payload');
            $table->string('signature')->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->string('status', 20)->default('received'); // received, processed, failed, duplicate
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });

        Schema::create('escrows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_xof');
            $table->string('status', 20)->default('held')->index(); // held, released, refunded, disputed
            $table->timestamp('release_after')->nullable(); // délai de contestation
            $table->timestamp('released_at')->nullable();
            $table->text('release_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->string('owner_type', 20); // user (livreur), shop (boutique)
            $table->unsignedBigInteger('owner_id');
            $table->string('currency', 3)->default('XOF');
            $table->unsignedBigInteger('balance_xof')->default(0); // cache du solde (source = ledger)
            $table->timestamps();
            $table->unique(['owner_type', 'owner_id']);
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // credit, debit
            $table->string('category', 30); // delivery_earning, commission, bonus, withdrawal, adjustment, refund
            $table->unsignedBigInteger('amount_xof');
            $table->unsignedBigInteger('balance_after_xof');
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->index(['wallet_id', 'created_at']);
        });

        Schema::create('courier_cashboxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('cash_held_xof')->default(0); // espèces détenues
            $table->unsignedBigInteger('amount_to_remit_xof')->default(0); // à reverser
            $table->unsignedBigInteger('ceiling_xof')->default(50000); // plafond caisse
            $table->timestamps();
        });

        Schema::create('remittances', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->string('direction', 15); // courier_to_platform, courier_to_shop, shop_payout, refund
            $table->string('payer_type', 20)->nullable(); // courier, shop, platform
            $table->unsignedBigInteger('payer_id')->nullable();
            $table->string('payee_type', 20)->nullable();
            $table->unsignedBigInteger('payee_id')->nullable();
            $table->unsignedBigInteger('amount_xof');
            $table->string('method', 20)->default('mobile_money'); // mobile_money, bank
            $table->string('proof_path')->nullable(); // preuve de transaction (privé)
            $table->string('status', 20)->default('pending')->index(); // pending, processing, completed, failed
            $table->string('period', 10)->nullable(); // instant, daily, weekly…
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->string('commissionable_type');
            $table->unsignedBigInteger('commissionable_id'); // order, delivery
            $table->string('beneficiary_type', 20); // platform, courier, shop
            $table->unsignedBigInteger('beneficiary_id')->nullable();
            $table->unsignedBigInteger('base_xof');
            $table->decimal('rate_percent', 5, 2);
            $table->unsignedBigInteger('amount_xof');
            $table->string('status', 15)->default('pending'); // pending, applied, waived
            $table->timestamps();
            $table->index(['commissionable_type', 'commissionable_id']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount_xof');
            $table->string('reason')->nullable();
            $table->string('method', 20)->default('original'); // original, wallet_credit, cash
            $table->string('status', 20)->default('pending'); // pending, processed, failed
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // Journal comptable en écritures équilibrées — aucune modification/suppression.
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // ex. 1000 caisse, 2000 dettes…
            $table->string('name');
            $table->string('type', 15); // asset, liability, revenue, expense
            $table->timestamps();
        });

        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('description');
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ledger_account_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('debit_xof')->default(0);
            $table->unsignedBigInteger('credit_xof')->default(0);
            $table->string('memo')->nullable();
            $table->timestamps();
            // Pas d'update/delete : journal inaltérable (corrections = écritures inverses).
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('ledger_accounts');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('remittances');
        Schema::dropIfExists('courier_cashboxes');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('escrows');
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('payments');
    }
};
