<?php

namespace App\Models;

use App\Scopes\ProfileScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

#[Fillable(['profile_id', 'name', 'amount_cents', 'paid', 'due_day', 'category_id', 'month_reference', 'recurring'])]
class Expense extends Model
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
        return $query->where('month_reference', $month);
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
            'paid' => 'boolean',
            'due_day' => 'integer',
            'month_reference' => 'string',
            'recurring' => 'boolean',
        ];
    }
}
