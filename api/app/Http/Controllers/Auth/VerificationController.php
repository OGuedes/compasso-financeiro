<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function verify(Request $request, $id, $hash)
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'error' => ['message' => 'Usuário não encontrado.'],
            ], 404);
        }

        $expected = hash('sha256', $user->email . $user->id . config('app.key'));

        if (! hash_equals($expected, $hash)) {
            return response()->json([
                'error' => ['message' => 'Link de verificação inválido ou expirado.'],
            ], 410);
        }

        if ($user->email_verified_at === null) {
            $user->update(['email_verified_at' => now()]);
        }

        return response()->json([
            'message' => 'E-mail verificado com sucesso.',
        ], 200);
    }
}
