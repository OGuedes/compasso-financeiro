<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->onDelete('cascade');
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['profile_id', 'name'], 'categories_profile_id_name_unique');
            $table->index('profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
