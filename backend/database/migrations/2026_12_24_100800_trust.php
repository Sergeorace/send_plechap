<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Confiance et qualité (CNF + EVA + INC litiges) — avis, litiges,
| pièces justificatives, liste noire
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete(); // qui note
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1-5
            $table->json('criteria')->nullable(); // ponctualité, état colis, courtoisie…
            $table->text('comment')->nullable();
            $table->text('merchant_reply')->nullable();
            $table->timestamp('merchant_replied_at')->nullable();
            $table->boolean('verified_purchase')->default(false);
            $table->string('status', 15)->default('published')->index(); // published, hidden, reported
            $table->timestamps();
            // Anti-abus : une évaluation par (auteur, cible, type)
            $table->unique(['author_id', 'delivery_id', 'product_id', 'shop_id', 'courier_id'], 'reviews_unique_target');
            $table->index(['product_id', 'status']);
            $table->index(['shop_id', 'status']);
            $table->index(['courier_id', 'status']);
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('opened_by')->constrained('users')->cascadeOnDelete();
            $table->string('opened_by_type', 15); // client, merchant, courier
            $table->string('reason');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('open')->index(); // open, under_review, resolved, closed
            $table->text('resolution')->nullable();
            $table->unsignedBigInteger('refund_amount_xof')->nullable();
            $table->unsignedBigInteger('compensation_xof')->nullable();
            $table->string('decision')->nullable(); // refund, compensate, sanction, reject
            $table->foreignId('arbitrator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('sla_due_at')->nullable(); // délai de traitement
            $table->timestamps();
        });

        Schema::create('dispute_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('file_path'); // stockage privé
            $table->string('type', 20)->default('document'); // photo, document
            $table->timestamps();
        });

        Schema::create('blacklist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 15); // client, courier, shop
            $table->string('reason');
            $table->text('details')->nullable();
            $table->string('status', 15)->default('active'); // active, appealed, lifted
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('lifted_at')->nullable();
            $table->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('appeal_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blacklist_entries');
        Schema::dropIfExists('dispute_evidences');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('reviews');
    }
};
