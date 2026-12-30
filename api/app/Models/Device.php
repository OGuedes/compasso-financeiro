<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name', 'fingerprint', 'last_used_at', 'expires_at'])]
class Device extends Model
{
    use HasFactory;

    public const TRUST_DAYS = 30;

    protected $hidden = ['fingerprint'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public static function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }

    /** Cria o aparelho confiável e devolve a chave em texto (só o aparelho a guarda). */
    public static function trust(User $user, ?string $name): string
    {
        $key = bin2hex(random_bytes(32));
        $user->devices()->create([
            'name' => $name ? mb_substr($name, 0, 120) : null,
            'fingerprint' => self::hashKey($key),
            'last_used_at' => now(),
            'expires_at' => now()->addDays(self::TRUST_DAYS),
        ]);

        return $key;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
