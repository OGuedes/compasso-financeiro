<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->onDelete('cascade');
            $table->string('description', 150);
            $table->integer('amount_cents');
            $table->char('month_reference', 7);
            $table->timestamps();
            $table->unique(['profile_id', 'description', 'month_reference'], 'incomes_profile_desc_month_unique');
            $table->index(['profile_id', 'month_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
