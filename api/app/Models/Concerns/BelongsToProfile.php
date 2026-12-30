<?php

namespace App\Models\Concerns;

use App\Models\Profile;
use App\Scopes\ProfileScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Isola o model pelo perfil ativo e preenche profile_id ao criar. */
trait BelongsToProfile
{
    protected static function bootBelongsToProfile(): void
    {
        static::addGlobalScope(new ProfileScope());
        static::creating(function ($model) {
            if (blank($model->profile_id) && app()->bound('current_profile_id')) {
                $model->profile_id = app('current_profile_id');
            }
        });
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
