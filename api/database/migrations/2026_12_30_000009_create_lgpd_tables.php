<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** LGPD (T-101): aceite versionado, exclusão com 30 dias e registro de acessos que sobrevive anonimizado. */
    public function up(): void
    {
        Schema::create('terms_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('version', 20);
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestampTz('accepted_at')->useCurrent();
            $table->index(['user_id', 'version']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestampTz('deletion_requested_at')->nullable()->after('blocked_at');
        });

        // Ao apagar a conta, os acessos ficam, sem dono (anonimizados).
        Schema::table('access_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['profile_id']);
        });
        Schema::table('access_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('profile_id')->references('id')->on('profiles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('access_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['profile_id']);
        });
        Schema::table('access_logs', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('profile_id')->references('id')->on('profiles')->cascadeOnDelete();
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('deletion_requested_at'));
        Schema::dropIfExists('terms_acceptances');
    }
};
