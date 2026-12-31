<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Communication et contenu (COM + SUP + ADM contenu + MOB) —
| notifications, préférences, modèles de messages, tickets support,
| signalements, bannières, pages d'info, feature flags, versions app,
| idempotence
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 50); // order_confirmed, delivery_update…
            $table->string('channel', 15)->default('push'); // push, sms, whatsapp, in_app
            $table->string('title');
            $table->text('body')->nullable();
            $table->json('data')->nullable();
            $table->string('locale', 5)->default('fr');
            $table->string('status', 15)->default('pending'); // pending, sent, delivered, failed, read
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50); // orders, deliveries, promotions, alerts…
            $table->json('channels')->default('{push}'); // canaux autorisés
            $table->timestamps();
            $table->unique(['user_id', 'type']);
        });

        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique(); // ex. order_confirmed_merchant
            $table->string('channel', 15)->default('push'); // push, sms, whatsapp
            $table->string('locale', 5)->default('fr');
            $table->string('subject')->nullable();
            $table->text('body'); // placeholders : {client_name}, {order_number}…
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30)->default('general'); // order, payment, delivery, account, other
            $table->string('subject');
            $table->text('description');
            $table->json('attachments')->nullable();
            $table->string('priority', 10)->default('normal'); // low, normal, high, urgent
            $table->string('status', 20)->default('open')->index(); // open, in_progress, waiting_customer, resolved, closed
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('author_type', 15); // customer, agent, system
            $table->text('body');
            $table->json('attachments')->nullable();
            $table->boolean('is_internal')->default(false); // note interne agent
            $table->timestamps();
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $table->string('target_type', 20); // shop, product, user, review, delivery
            $table->unsignedBigInteger('target_id');
            $table->string('reason');
            $table->text('description')->nullable();
            $table->string('status', 15)->default('pending')->index(); // pending, reviewed, actioned, dismissed
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('image_path')->nullable();
            $table->string('link')->nullable();
            $table->string('position', 20)->default('home_hero'); // home_hero, home_mid, catalog_top
            $table->string('audience', 15)->default('all'); // all, client, merchant, courier
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position_order')->default(0);
            $table->timestamps();
        });

        Schema::create('info_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique(); // about, how-it-works, delivery-pricing, faq, contact, terms, privacy
            $table->string('title');
            $table->longText('content')->nullable(); // HTML/markdown
            $table->string('type', 15)->default('page'); // page, faq
            $table->string('locale', 5)->default('fr');
            $table->string('audience', 15)->default('public'); // public, client, merchant, courier
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->boolean('enabled')->default(false);
            $table->json('rules')->nullable(); // ciblage par rôle/version/plateforme
            $table->timestamps();
        });

        Schema::create('app_versions', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 10); // android, ios, web
            $table->string('min_version', 20); // version minimale obligatoire
            $table->string('latest_version', 20);
            $table->string('store_url')->nullable();
            $table->boolean('force_update')->default(false);
            $table->timestamps();
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('route');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->longText('response_body')->nullable();
            $table->timestamps();
            $table->unique(['key', 'user_id', 'route']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('app_versions');
        Schema::dropIfExists('feature_flags');
        Schema::dropIfExists('info_pages');
        Schema::dropIfExists('banners');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
    }
};
