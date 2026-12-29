<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->onDelete('cascade');
            $table->boolean('planning')->default(true);
            $table->boolean('ir')->default(false);
            $table->boolean('das')->default(false);
            $table->boolean('receipts_ai')->default(false);
            $table->boolean('banking')->default(false);
            $table->boolean('accountant_sharing')->default(false);
            $table->timestamps();

            $table->unique('profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_tools');
    }
};
