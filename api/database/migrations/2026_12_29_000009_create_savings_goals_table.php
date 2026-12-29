<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->onDelete('cascade');
            $table->char('month_reference', 7);
            $table->decimal('percentage', 5, 2)->default(20.00);
            $table->timestamps();
            $table->unique(['profile_id', 'month_reference'], 'savings_goals_profile_month_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_goals');
    }
};
