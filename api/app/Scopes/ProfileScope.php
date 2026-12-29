<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class ProfileScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $profileId = app()->bound('current_profile_id') ? app('current_profile_id') : null;

        // Nenhum perfil ativo: isola por padrão (não retorna nada)
        if ($profileId === null) {
            $builder->where('profile_id', null);
            return;
        }

        $builder->where('profile_id', $profileId);
    }
}
