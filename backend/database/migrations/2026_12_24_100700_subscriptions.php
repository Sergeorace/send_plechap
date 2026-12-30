<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Abonnements (ABO) — offres paramétrables, abonnements, factures
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('audience', 15); // merchant, courier
            $table->string('name'); // Découverte, Essentiel, Pro / Standard, Pass, Pro
            $table->string('slug');
            $table->unsignedBigInteger('price_xof')->default(0);
            $table->string('billing_period', 10)->default('monthly');
            $table->decimal('commission_rate', 5, 2)->default(0); // commission appliquée
            $table->unsignedInteger('trial_days')->default(0);
            $table->json('benefits')->nullable();
            $table->json('limits')->nullable(); // articles, employees, shops, stats…
            $table->boolean('is_free_tier')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['audience', 'slug']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('subscriber_type', 15); // user (livreur), shop (commerçant)
            $table->unsignedBigInteger('subscriber_id');
            $table->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('status', 20)->default('trialing')->index();
            // trialing, active, past_due, grace_period, cancelled, expired
            $table->timestamp('started_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->string('cancel_at_period_end', 5)->default('false');
            $table->boolean('auto_renew')->default(true);
            $table->boolean('wallet_debit_consent')->default(false); // prélèvement portefeuille (ABO-13)
            $table->string('launch_code')->nullable(); // codes de lancement (ABO-14)
            $table->timestamps();
            $table->index(['subscriber_type', 'subscriber_id']);
        });

        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 30)->unique();
            $table->unsignedBigInteger('amount_xof');
            $table->string('currency', 3)->default('XOF');
            $table->string('status', 20)->default('pending'); // pending, paid, failed, refunded
            $table->string('period_start')->nullable();
            $table->string('period_end')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('subscription_plans');
    }
};
