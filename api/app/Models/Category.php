<?php

namespace App\Models;

use App\Scopes\ProfileScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['profile_id', 'name'])]
class Category extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope(new ProfileScope());
        static::creating(function ($model) {
            if (blank($model->profile_id) && app()->bound('current_profile_id')) {
                $model->profile_id = app('current_profile_id');
            }
        });
    }

    public static function existsByName(string $name): bool
    {
        return self::where('name', $name)->exists();
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
