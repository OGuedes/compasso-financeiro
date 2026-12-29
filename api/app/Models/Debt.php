<?php

namespace App\Models;

use App\Scopes\ProfileScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['profile_id', 'name', 'creditor', 'total_amount_cents', 'total_installments', 'installments_paid', 'amount_paid_cents', 'due_day', 'observation'])]
class Debt extends Model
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

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    protected function casts(): array
    {
        return [
            'total_amount_cents' => 'integer',
            'total_installments' => 'integer',
            'installments_paid' => 'integer',
            'amount_paid_cents' => 'integer',
            'due_day' => 'integer',
        ];
    }

    public function saldoDevedor(): int
    {
        return max(0, $this->total_amount_cents - $this->amount_paid_cents);
    }

    public function valorParcela(): float
    {
        return (float) $this->total_amount_cents / max(1, $this->total_installments);
    }
}
