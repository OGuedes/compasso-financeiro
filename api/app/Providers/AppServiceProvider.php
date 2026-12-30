<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\Profile;
use App\Policies\ProfilePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Profile::class, ProfilePolicy::class);

        // Nomes estáveis no banco para os itens que recebem comprovante (attachable_type).
        Relation::morphMap([
            'ir_asset' => \App\Models\IrAsset::class,
            'ir_deductible' => \App\Models\IrDeductible::class,
            'das_return' => \App\Models\DasReturn::class,
        ]);
    }
}
