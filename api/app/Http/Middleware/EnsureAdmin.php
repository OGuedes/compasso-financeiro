<?php

namespace App\Http\Middleware;

use App\Support\TwoFactorTokens;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Só o master, com 2FA feito e token de admin (D27). */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->is_admin && TwoFactorTokens::isAdmin($user->currentAccessToken())) {
            return $next($request);
        }

        return response()->json(['error' => ['message' => 'Acesso restrito ao administrador.']], 403);
    }
}
