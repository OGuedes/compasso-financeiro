<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Conta bloqueada pelo master (D28): não entra e perde as sessões. */
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->timestampTz('blocked_at')->nullable()->after('is_admin'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('blocked_at'));
    }
};
