<?php

namespace App\Http\Middleware;

use App\Support\TwoFactorTokens;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Libera a rota só para token emitido depois de um código 2FA válido. Não há caminho sem 2FA. */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->blocked_at) {
            return response()->json(['error' => ['message' => 'Esta conta está bloqueada. Fale com o suporte.']], 403);
        }

        if ($user && $user->isTwoFactorEnabled() && TwoFactorTokens::isFull($user->currentAccessToken())) {
            return $next($request);
        }

        return response()->json([
            'error' => ['message' => 'A segunda etapa (2FA) é obrigatória. Complete a verificação para continuar.'],
        ], 403);
    }
}
