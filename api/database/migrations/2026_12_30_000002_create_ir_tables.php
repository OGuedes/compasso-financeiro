<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Colunas criptografadas são text: o valor cifrado não cabe em integer/varchar(18). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ir_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('group', 20);
            $table->string('code', 10);
            $table->string('description', 255);
            $table->date('acquisition_date')->nullable();
            $table->text('acquisition_amount_cents')->nullable(); // criptografado
            $table->text('situation_dec_31')->nullable();         // criptografado: {"2025": 5000000}
            $table->text('owner_cpf_cnpj')->nullable();           // criptografado
            $table->timestamps();
            $table->index(['profile_id', 'group', 'code']);
            $table->index(['profile_id', 'acquisition_date']);
        });

        Schema::create('ir_deductibles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->text('description')->nullable();        // criptografado
            $table->text('recipient_cpf_cnpj')->nullable(); // criptografado
            $table->integer('amount_cents');
            $table->smallInteger('year');
            $table->timestamps();
            $table->index(['profile_id', 'type', 'year']);
        });

        Schema::create('ir_income_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('source_name', 255);
            $table->text('source_cnpj')->nullable(); // criptografado
            $table->smallInteger('year');
            $table->integer('amount_cents');
            $table->timestamps();
            $table->index(['profile_id', 'year']);
            $table->index(['profile_id', 'source_name']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE ir_deductibles ADD CONSTRAINT ir_deductibles_amount_positive CHECK (amount_cents > 0)');
            DB::statement('ALTER TABLE ir_income_sources ADD CONSTRAINT ir_income_sources_amount_positive CHECK (amount_cents >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ir_income_sources');
        Schema::dropIfExists('ir_deductibles');
        Schema::dropIfExists('ir_assets');
    }
};
