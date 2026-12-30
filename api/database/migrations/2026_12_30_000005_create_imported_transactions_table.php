<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lançamentos de extrato já importados (evita duplicar ao subir o mesmo arquivo de novo). */
    public function up(): void
    {
        Schema::create('imported_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('external_id', 120);
            $table->string('target_type', 20); // purchase | income | skip
            $table->unsignedBigInteger('target_id')->nullable();
            $table->timestamps();
            $table->unique(['profile_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('imported_transactions');
    }
};
