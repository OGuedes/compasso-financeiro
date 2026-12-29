<?php

namespace App\Http\Controllers\Auth;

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

        if ($user->isTwoFactorEnabled()) {
            $request->session()->put('2fa_pending_user_id', $user->id);
            $request->session()->put('2fa_pending_email', $user->email);

            return response()->json([
                'requires_2fa' => true,
                'two_factor_enabled' => true,
                'email' => $user->email,
            ], 200);
        }

        $this->issueAuthenticatedResponse($request, $user);

        return response()->json([
            'token' => $request->session()->get('api_token'),
            'requires_2fa' => false,
            'two_factor_enabled' => $user->isTwoFactorEnabled(),
        ], 200);
    }

    protected function issueAuthenticatedResponse($request, $user): void
    {
        $token = $user->createToken('api')->plainTextToken;
        $request->session()->put('api_token', $token);
        $request->session()->put('two_factor_verified', true);
        $request->session()->put('two_factor_verified_at', now()->toISOString());
    }
}
