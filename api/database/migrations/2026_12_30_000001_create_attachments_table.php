<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            // Nulo enquanto o item (bem, dedutível, DAS) ainda não foi salvo: o formulário
            // envia o arquivo antes e vincula ao salvar.
            $table->string('attachable_type', 100)->nullable();
            $table->unsignedBigInteger('attachable_id')->nullable();
            $table->string('file_name', 255);
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');
            $table->string('disk', 50)->default('local');
            $table->timestamps();
            $table->index(['attachable_type', 'attachable_id']);
            $table->index('profile_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
