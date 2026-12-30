<?php

namespace App\Http\Middleware;

use App\Support\TwoFactorTokens;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rotas da segunda etapa: aceitam só o token provisório emitido após a senha. */
class EnsurePendingTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (TwoFactorTokens::isPending($request->user()?->currentAccessToken())) {
            return $next($request);
        }

        return response()->json([
            'error' => ['message' => 'Faça login com e-mail e senha antes da segunda etapa.'],
        ], 401);
    }
}
