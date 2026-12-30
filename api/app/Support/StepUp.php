<?php

namespace App\Support;

use App\Core\HttpException;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** Ações sensíveis pedem o código do autenticador de novo (spec 11, seção 2). */
final class StepUp
{
    public static function require(User $user, ?string $code): void
    {
        if (! $user->isTwoFactorEnabled() || ! $user->two_factor_secret) {
            throw new HttpException(409, 'Ative o 2FA antes desta ação.');
        }
        if (! preg_match('/^\d{6}$/', (string) $code)) {
            throw new HttpException(422, 'Digite o código de 6 dígitos do autenticador.', ['code' => ['Digite o código de 6 dígitos do autenticador.']]);
        }

        $cacheKey = "2fa:last-timestamp:{$user->id}";
        $timestamp = app('pragmarx.google2fa')->verifyKeyNewer($user->two_factor_secret, $code, (int) Cache::get($cacheKey, 0));
        if (! is_int($timestamp)) {
            throw new HttpException(401, 'Código inválido. Tente novamente.', ['code' => ['Código inválido.']]);
        }
        Cache::put($cacheKey, $timestamp, now()->addMinutes(5));
    }
}
