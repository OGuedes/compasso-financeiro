<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->onDelete('cascade');
            $table->string('name', 150);
            $table->string('creditor', 150)->nullable();
            $table->integer('total_amount_cents');
            $table->unsignedSmallInteger('total_installments')->default(1);
            $table->unsignedSmallInteger('installments_paid')->default(0);
            $table->integer('amount_paid_cents')->default(0);
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->text('observation')->nullable();
            $table->timestamps();
            $table->index(['profile_id', 'installments_paid', 'total_installments']);
            $table->index(['profile_id', 'due_day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
