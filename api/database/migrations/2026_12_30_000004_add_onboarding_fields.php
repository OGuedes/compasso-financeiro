<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Primeiro acesso concluído para este perfil (null = mostrar o onboarding).
        Schema::table('profile_tools', function (Blueprint $table) {
            $table->timestampTz('completed_at')->nullable()->after('accountant_sharing');
        });
        // Finalidade escolhida no primeiro acesso: personal | business | both.
        Schema::table('users', function (Blueprint $table) {
            $table->string('purpose', 10)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('profile_tools', fn (Blueprint $table) => $table->dropColumn('completed_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('purpose'));
    }
};
