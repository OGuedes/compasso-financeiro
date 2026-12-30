<?php

namespace App\Http\Controllers\Auth;

use App\Support\TwoFactorTokens;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function store(LoginRequest $request)
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return response()->json([
                'error' => ['message' => 'Credenciais inválidas.'],
            ], 401);
        }

        if ($user->blocked_at) {
            return response()->json(['error' => ['message' => 'Esta conta está bloqueada. Fale com o suporte.']], 403);
        }

        // O master só entra pelo login do admin (GitHub/Google + 2FA).
        if ($user->is_admin) {
            return response()->json(['error' => ['message' => 'Use o login do admin.']], 403);
        }

        // Aparelho confiável (T-008): 2FA já confirmado neste aparelho há menos de 30 dias.
        $device = $user->isTwoFactorEnabled() ? $user->validDevice($request->input('device_token')) : null;
        if ($device) {
            $device->forceFill(['last_used_at' => now()])->save();

            return response()->json([
                'token' => TwoFactorTokens::issueFull($user),
                'requires_2fa' => false,
                'two_factor_enabled' => true,
                'trusted_until' => $device->expires_at->toIso8601String(),
                'deletion_scheduled_for' => $user->deletionScheduledFor()?->toIso8601String(),
            ], 200);
        }

        // A senha sozinha nunca libera o sistema: o token só serve para a segunda etapa.
        return response()->json([
            'token' => TwoFactorTokens::issuePending($user),
            'requires_2fa' => true,
            'two_factor_enabled' => $user->isTwoFactorEnabled(),
        ], 200);
    }
}
