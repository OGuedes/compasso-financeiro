<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function setup(Request $request)
    {
        $user = $request->user();

        if ($user->isTwoFactorEnabled()) {
            return response()->json([
                'error' => ['message' => 'O 2FA já está ativado.'],
            ], 400);
        }

        $google2fa = app('pragmarx.google2fa');
        $secret = $google2fa->generateSecretKey();
        $recoveryCodes = $this->generateRecoveryCodes();
        $qrCodeUri = $google2fa->getQRCodeUrl('Compasso', $user->email, $secret);

        $request->session()->put('2fa_setup_secret', $secret);
        $request->session()->put('2fa_setup_recovery_codes', $recoveryCodes);

        return response()->json([
            'qr_code_uri' => $qrCodeUri,
            'secret_key' => $secret,
            'recovery_codes' => $recoveryCodes,
            'message' => 'Escaneie o QR code no seu aplicativo autenticador ou insira a chave manualmente. Depois, confirme com o código de 6 dígitos.',
        ], 200);
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string',
        ]);
        $code = $validated['code'];
        $google2fa = app('pragmarx.google2fa');

        // Caso A: ativando o 2FA pela primeira vez (setup)
        $setupSecret = $request->session()->get('2fa_setup_secret');
        if ($setupSecret) {
            if (! $google2fa->verifyKey($setupSecret, $code)) {
                return response()->json([
                    'error' => ['message' => 'Código inválido. Tente novamente.'],
                ], 401);
            }

            $user = $request->user();
            $user->update([
                'two_factor_secret' => $setupSecret,
                'recovery_codes' => json_encode($request->session()->get('2fa_setup_recovery_codes')),
                'two_factor_enabled' => true,
            ]);

            $request->session()->forget(['2fa_setup_secret', '2fa_setup_recovery_codes']);
            $request->session()->put('two_factor_verified', true);

            return response()->json([
                'message' => '2FA ativado com sucesso. Guarde os códigos de recuperação.',
            ], 200);
        }

        // Caso B: login pendente de segunda etapa
        $pendingUserId = $request->session()->get('2fa_pending_user_id');
        if ($pendingUserId) {
            $user = User::find($pendingUserId);

            if (! $user || ! $google2fa->verifyKey($user->two_factor_secret, $code)) {
                return response()->json([
                    'error' => ['message' => 'Código inválido.'],
                ], 401);
            }

            $request->session()->forget('2fa_pending_user_id');
            $this->issueAuthenticatedResponse($request, $user);

            return response()->json([
                'token' => $request->session()->get('api_token'),
                'requires_2fa' => false,
            ], 200);
        }

        return response()->json([
            'error' => ['message' => 'Nenhuma verificação de 2FA pendente.'],
        ], 400);
    }

    public function recovery(Request $request)
    {
        $validated = $request->validate([
            'recovery_code' => 'required|string',
        ]);
        $code = $validated['recovery_code'];

        $pendingUserId = $request->session()->get('2fa_pending_user_id');
        if (! $pendingUserId) {
            return response()->json([
                'error' => ['message' => 'Nenhuma verificação de 2FA pendente.'],
            ], 400);
        }

        $user = User::find($pendingUserId);
        if (! $user) {
            return response()->json([
                'error' => ['message' => 'Usuário não encontrado.'],
            ], 404);
        }

        $codes = json_decode($user->recovery_codes ?? '[]', true) ?? [];
        if (! in_array($code, $codes, true)) {
            return response()->json([
                'error' => ['message' => 'Código de recuperação inválido.'],
            ], 401);
        }

        $codes = array_values(array_diff($codes, [$code]));
        $user->update([
            'recovery_codes' => json_encode($codes),
        ]);

        $request->session()->forget('2fa_pending_user_id');
        $this->issueAuthenticatedResponse($request, $user);

        return response()->json([
            'token' => $request->session()->get('api_token'),
            'requires_2fa' => false,
            'message' => 'Acesso autorizado por código de recuperação.',
        ], 200);
    }

    protected function issueAuthenticatedResponse(Request $request, User $user): void
    {
        $token = $user->createToken('api')->plainTextToken;
        $request->session()->put('api_token', $token);
        $request->session()->put('two_factor_verified', true);
        $request->session()->put('two_factor_verified_at', now()->toISOString());
    }

    protected function generateRecoveryCodes(): array
    {
        $codes = [];
        while (count($codes) < 8) {
            $codes[] = bin2hex(random_bytes(4));
        }
        return $codes;
    }
}
