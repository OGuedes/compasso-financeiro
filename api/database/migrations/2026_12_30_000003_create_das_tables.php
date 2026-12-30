<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Valores fiscais por ano (a confirmar com fonte oficial). Ver config/fiscal.php.
        Schema::create('fiscal_config', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year')->unique();
            $table->integer('minimum_wage_cents');
            $table->decimal('mei_inss_percent', 5, 2);
            $table->integer('mei_icms_cents');
            $table->integer('mei_iss_cents');
            $table->integer('mei_annual_limit_cents');
            $table->unsignedTinyInteger('limit_alert_percent')->default(80);
            $table->unsignedTinyInteger('das_due_day')->default(20);
            $table->timestamps();
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->string('mei_activity', 20)->nullable()->after('cnpj'); // commerce | services | both
        });

        Schema::create('monthly_revenue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->char('month_reference', 7);
            $table->integer('revenue_cents')->default(0);
            $table->timestamps();
            $table->unique(['profile_id', 'month_reference']);
        });

        Schema::create('das_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->char('month_reference', 7);
            $table->integer('estimated_das_cents')->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestampTz('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['profile_id', 'month_reference']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE monthly_revenue ADD CONSTRAINT monthly_revenue_non_negative CHECK (revenue_cents >= 0)');
            DB::statement('ALTER TABLE das_returns ADD CONSTRAINT das_returns_non_negative CHECK (estimated_das_cents >= 0)');
            DB::statement("ALTER TABLE das_returns ADD CONSTRAINT das_returns_status CHECK (status IN ('pending', 'paid'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('das_returns');
        Schema::dropIfExists('monthly_revenue');
        Schema::table('profiles', fn (Blueprint $table) => $table->dropColumn('mei_activity'));
        Schema::dropIfExists('fiscal_config');
    }
};
