<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'type', 'name', 'cpf', 'cnpj', 'mei_activity', 'is_active'])]
#[Hidden([])]
class Profile extends Model
{
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tool(): HasOne
    {
        return $this->hasOne(ProfileTool::class);
    }

    protected function casts(): array
    {
        return [
            'cpf' => 'encrypted',
            'cnpj' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function isPf(): bool
    {
        return $this->type === 'pf';
    }

    public function isPj(): bool
    {
        return $this->type === 'pj';
    }
}
