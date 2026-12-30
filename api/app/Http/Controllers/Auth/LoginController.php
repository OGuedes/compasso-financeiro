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

        // A senha sozinha nunca libera o sistema: o token só serve para a segunda etapa.
        return response()->json([
            'token' => TwoFactorTokens::issuePending($user),
            'requires_2fa' => true,
            'two_factor_enabled' => $user->isTwoFactorEnabled(),
        ], 200);
    }
}
