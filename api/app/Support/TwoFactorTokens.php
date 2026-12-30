<?php

namespace App\Support;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Tokens do login em duas etapas.
 *
 * - PENDING: emitido após a senha. Só serve para configurar/confirmar o 2FA e expira rápido.
 * - FULL: emitido só depois de um código TOTP (ou de recuperação) válido.
 *
 * A habilidade "*" do Sanctum NÃO conta como FULL: o middleware exige a palavra exata.
 */
final class TwoFactorTokens
{
    public const PENDING = '2fa:pending';
    public const FULL = '2fa:verified';
    public const ADMIN = 'admin';
    public const PENDING_TTL_MINUTES = 10;

    public static function issuePending(User $user): string
    {
        return $user->createToken('login-pending', [self::PENDING], now()->addMinutes(self::PENDING_TTL_MINUTES))->plainTextToken;
    }

    public static function issueFull(User $user): string
    {
        if ($user->is_admin) {
            // Master: sessão curta e marcada como admin (D27).
            return $user->createToken('admin', [self::FULL, self::ADMIN], now()->addHours(config('admin.token_hours')))->plainTextToken;
        }

        return $user->createToken('api', [self::FULL])->plainTextToken;
    }

    public static function isFull(mixed $token): bool
    {
        return $token instanceof PersonalAccessToken && in_array(self::FULL, $token->abilities ?? [], true);
    }

    public static function isAdmin(mixed $token): bool
    {
        return self::isFull($token) && in_array(self::ADMIN, $token->abilities ?? [], true);
    }

    public static function isPending(mixed $token): bool
    {
        return $token instanceof PersonalAccessToken && in_array(self::PENDING, $token->abilities ?? [], true);
    }
}
