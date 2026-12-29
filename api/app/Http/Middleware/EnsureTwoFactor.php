<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->isTwoFactorEnabled()) {
            return $next($request);
        }

        if ($request->session()->get('two_factor_verified')) {
            return $next($request);
        }

        return response()->json([
            'error' => [
                'message' => 'A segunda etapa (2FA) é obrigatória. Complete a verificação para continuar.',
            ],
        ], 403);
    }
}
