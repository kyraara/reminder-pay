<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meals', function (Blueprint $table) {
            $table->string('photo', 80)->nullable();
            $table->boolean('shared')->nullable(); // kosong berarti ikut pilihan "Catatan makan" di profil
            $table->timestamp('hearted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('meals', fn (Blueprint $table) => $table->dropColumn(['photo', 'shared', 'hearted_at']));
    }
};
