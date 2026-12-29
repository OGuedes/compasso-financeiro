<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->onDelete('cascade');
            $table->string('name', 150);
            $table->integer('amount_cents');
            $table->boolean('paid')->default(false);
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            $table->char('month_reference', 7);
            $table->boolean('recurring')->default(false);
            $table->timestamps();
            $table->index(['profile_id', 'month_reference']);
            $table->index(['profile_id', 'paid', 'month_reference', 'due_day']);
            $table->index(['profile_id', 'month_reference', 'recurring']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
