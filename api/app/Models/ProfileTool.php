<?php

namespace App\Models;

use App\Scopes\ProfileScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['profile_id', 'planning', 'ir', 'das', 'receipts_ai', 'banking', 'accountant_sharing', 'completed_at'])]
class ProfileTool extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::addGlobalScope(new ProfileScope());
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    protected function casts(): array
    {
        return [
            'planning' => 'boolean',
            'ir' => 'boolean',
            'das' => 'boolean',
            'receipts_ai' => 'boolean',
            'banking' => 'boolean',
            'accountant_sharing' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }
}
