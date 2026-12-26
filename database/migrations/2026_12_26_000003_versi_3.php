<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('recovery_code')->nullable(); // hash
            $table->string('pin')->nullable(); // hash
            $table->unique('role'); // satu Pay Pay, satu pendamping. Database sendiri yang menolak akun ketiga.
        });
        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->string('role', 10);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
        Schema::table('profiles', function (Blueprint $table) {
            $table->boolean('water_alarm')->default(true);
            $table->boolean('hide_weight')->default(false);
        });
        Schema::table('schedule_items', fn (Blueprint $table) => $table->boolean('alarm')->default(false));
        DB::table('schedule_items')->whereIn('kind', ['sarapan', 'makan_siang', 'makan_malam'])->update(['alarm' => true]);
        Schema::create('alarms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_item_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('rings')->default(1);
            $table->timestamp('next_at')->nullable(); // kosong berarti sudah dijawab atau sudah tiga kali
            $table->timestamps();
            $table->unique(['schedule_item_id', 'date']);
        });
        Schema::create('menu_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('slot', 20);
            $table->string('name', 80);
            $table->json('ingredients');
            $table->string('steps', 500);
            $table->timestamps();
            $table->unique(['user_id', 'date', 'slot']);
        });
        Schema::table('day_logs', function (Blueprint $table) {
            $table->boolean('rest')->default(false);
            $table->boolean('walked')->default(false); // dipakai pendamping, Pay Pay memakai jadwal olahraganya
        });
        Schema::table('messages', function (Blueprint $table) {
            $table->string('audio', 80)->nullable();
            $table->unsignedSmallInteger('audio_seconds')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn(['audio', 'audio_seconds']));
        Schema::table('day_logs', fn (Blueprint $table) => $table->dropColumn(['rest', 'walked']));
        Schema::dropIfExists('menu_plans');
        Schema::dropIfExists('alarms');
        Schema::table('schedule_items', fn (Blueprint $table) => $table->dropColumn('alarm'));
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn(['water_alarm', 'hide_weight']));
        Schema::dropIfExists('invites');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['role']);
            $table->dropColumn(['recovery_code', 'pin']);
        });
    }
};
