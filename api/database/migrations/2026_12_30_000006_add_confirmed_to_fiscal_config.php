<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ano fiscal confirmado por alguém (hoje o dono; no futuro o admin master). */
    public function up(): void
    {
        Schema::table('fiscal_config', function (Blueprint $table) {
            $table->timestampTz('confirmed_at')->nullable();
        });
        DB::table('fiscal_config')->where('year', 2026)->update(['confirmed_at' => now()]); // D22
    }

    public function down(): void
    {
        Schema::table('fiscal_config', fn (Blueprint $table) => $table->dropColumn('confirmed_at'));
    }
};
