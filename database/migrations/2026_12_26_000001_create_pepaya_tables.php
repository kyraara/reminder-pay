<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->decimal('target_weight', 5, 1)->nullable();
            $table->string('goal')->nullable();
            $table->string('favorites')->nullable();
            $table->string('avoid_foods')->nullable();
            $table->boolean('has_condition')->default(false);
            $table->boolean('doctor_ok')->default(false);
            $table->unsignedSmallInteger('water_target_ml')->default(2000);
            // Semua izin mulai dari "tidak", Pay Pay yang membukanya sendiri.
            $table->boolean('share_weight')->default(false);
            $table->boolean('share_meals')->default(false);
            $table->boolean('share_mood')->default(false);
            $table->boolean('ai_enabled')->default(false);
            $table->timestamp('onboarded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('title', 80);
            $table->string('time', 5);
            $table->json('days'); // 1 = Senin sampai 7 = Minggu
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_item_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->timestamps();
            $table->unique(['schedule_item_id', 'date']);
        });

        Schema::create('weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('kg', 5, 1);
            $table->decimal('waist_cm', 5, 1)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('day_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedSmallInteger('water_ml')->default(0);
            $table->decimal('sleep_hours', 3, 1)->nullable();
            $table->unsignedTinyInteger('mood')->nullable(); // 1 sampai 5
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('slot', 20);
            $table->string('description', 200);
            $table->string('portion', 10); // kecil, sedang, besar
            $table->timestamps();
            $table->index(['user_id', 'date']);
        });

        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_id')->constrained('users')->cascadeOnDelete();
            $table->string('body', 200);
            $table->string('time', 5)->index();
            $table->json('days');
            $table->string('condition', 30)->default('selalu');
            $table->boolean('active')->default(true);
            $table->date('last_handled_on')->nullable();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_id')->constrained('users')->cascadeOnDelete();
            $table->string('body', 500);
            $table->boolean('is_reminder')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['to_id', 'read_at']);
        });

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('p256dh');
            $table->string('auth');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['push_subscriptions', 'messages', 'reminders', 'meals', 'day_logs', 'weights', 'checks', 'schedule_items', 'profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
