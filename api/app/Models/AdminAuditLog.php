<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

#[Fillable(['user_id', 'action', 'target', 'meta', 'ip'])]
class AdminAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    /** Registra uma ação do master (ou tentativa de entrar). */
    public static function record(Request $request, string $action, ?string $target = null, array $meta = [], ?int $userId = null): void
    {
        static::create([
            'user_id' => $userId ?? $request->user()?->id,
            'action' => $action,
            'target' => $target,
            'meta' => $meta ?: null,
            'ip' => $request->ip(),
        ]);
    }
}
