<?php

namespace App\Models;

use App\Scopes\ProfileScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['profile_id', 'attachable_type', 'attachable_id', 'file_name', 'file_path', 'mime_type', 'file_size', 'disk'])]
#[Hidden(['file_path', 'disk'])]
class Attachment extends Model
{
    /** Tipos de item que aceitam comprovante (models chegam nos marcos F e G). */
    public const ATTACHABLE_TYPES = ['ir_asset', 'ir_deductible', 'das_return'];

    public const ALLOWED_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
    ];

    public const MAX_BYTES = 10 * 1024 * 1024;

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
        return ['file_size' => 'integer', 'attachable_id' => 'integer'];
    }
}
