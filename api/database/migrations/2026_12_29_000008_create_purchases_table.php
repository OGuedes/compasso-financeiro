<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->onDelete('cascade');
            $table->string('name', 150);
            $table->integer('amount_cents');
            $table->date('date');
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            $table->text('observation')->nullable();
            $table->timestamps();
            $table->index(['profile_id', 'date']);
            $table->index(['profile_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
