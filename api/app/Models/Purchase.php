<?php

namespace App\Models;

use App\Scopes\ProfileScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

#[Fillable(['profile_id', 'name', 'amount_cents', 'date', 'category_id', 'observation'])]
class Purchase extends Model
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

    public function scopeByMonth(Builder $query, string $month): Builder
    {
        $start = $month . '-01';
        $end = (new \DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
        return $query->where('date', '>=', $start)->where('date', '<', $end);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'date' => 'date',
        ];
    }
}
