<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** 01Salon : salons, coiffeurs, prestations, file d'attente, rendez-vous, notifications. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 2)->nullable()->after('role');
        });

        Schema::create('salons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('address', 190)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('color', 7)->default('#0b1f3a');
            $table->string('mode', 8)->default('both');           // queue | booking | both
            $table->boolean('queue_open')->default(false);
            $table->unsignedSmallInteger('avg_minutes')->default(20);
            $table->unsignedTinyInteger('notify_before')->default(2);
            $table->unsignedSmallInteger('slot_minutes')->default(15);
            $table->unsignedTinyInteger('days_ahead')->default(14);
            $table->unsignedSmallInteger('min_notice')->default(60);
            $table->json('hours')->nullable();
            $table->string('default_locale', 2)->default('ar');
            // liaison 01Fidélité
            $table->text('fidelite_key')->nullable();             // clé de liaison (chiffrée)
            $table->string('fidelite_name', 120)->nullable();
            $table->string('fidelite_url')->nullable();           // page d'inscription de la carte (QR commun)
            $table->timestamp('fidelite_linked_at')->nullable();
            $table->string('plan', 20)->default('pro');
            $table->date('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('duration')->default(30);   // minutes
            $table->unsignedInteger('price')->nullable();            // DA
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // file d'attente : un ticket par client et par passage
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->date('day');
            $table->unsignedSmallInteger('number');
            $table->char('token', 40)->unique();
            $table->string('name', 80);
            $table->string('phone', 20)->nullable();
            $table->string('locale', 2)->nullable();
            $table->string('source', 8)->default('online');          // online | walkin
            $table->string('status', 10)->default('waiting');        // waiting | called | done | no_show | cancelled
            $table->timestamp('called_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('notified_at')->nullable();            // « bientôt votre tour » envoyé
            $table->timestamp('stamped_at')->nullable();             // tampon 01Fidélité donné
            $table->timestamps();
            $table->unique(['salon_id', 'day', 'number']);
            $table->index(['salon_id', 'day', 'status']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_name', 80);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->char('token', 40)->unique();
            $table->string('name', 80);
            $table->string('phone', 20);
            $table->string('locale', 2)->nullable();
            $table->string('note', 190)->nullable();
            $table->string('status', 10)->default('confirmed');      // confirmed | done | no_show | cancelled
            $table->string('cancelled_by', 8)->nullable();           // client | salon
            $table->timestamp('reminded_at')->nullable();
            $table->timestamp('stamped_at')->nullable();
            $table->timestamps();
            $table->index(['salon_id', 'starts_at']);
            $table->index(['staff_id', 'starts_at']);
        });

        // un ticket, un rendez-vous ou le compte du salon peuvent être abonnés aux notifications
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->morphs('subscriber');
            $table->text('endpoint');
            $table->char('endpoint_hash', 64);
            $table->string('p256dh', 200);
            $table->string('auth', 100);
            $table->timestamps();
            $table->unique(['subscriber_type', 'subscriber_id', 'endpoint_hash'], 'push_subs_unique'); // nom court : MySQL limite à 64 caractères
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('services');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('salons');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('locale'));
    }
};
