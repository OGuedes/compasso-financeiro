<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\User;
use App\Support\TwoFactorTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Todas as rotas exigem o token provisório do login (middleware 2fa.pending). */
class TwoFactorController extends Controller
{
    private const RECOVERY_CODES = 8;

    public function setup(Request $request)
    {
        $user = $request->user();

        if ($user->isTwoFactorEnabled()) {
            return response()->json(['error' => ['message' => 'O 2FA já está ativado.']], 409);
        }

        $google2fa = app('pragmarx.google2fa');
        $secret = $google2fa->generateSecretKey();
        $recoveryCodes = $this->generateRecoveryCodes();

        // Guardado já criptografado, mas só vale depois de confirmado em /2fa/verify.
        $user->forceFill([
            'two_factor_secret' => $secret,
            'recovery_codes' => json_encode(array_map(fn ($c) => Hash::make($c), $recoveryCodes)),
            'two_factor_enabled' => false,
        ])->save();

        return response()->json([
            'qr_code_uri' => $google2fa->getQRCodeUrl('Compasso', $user->email, $secret),
            'secret_key' => $secret,
            'recovery_codes' => $recoveryCodes,
            'message' => 'Escaneie o QR code no seu aplicativo autenticador ou insira a chave manualmente. Depois, confirme com o código de 6 dígitos.',
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'digits:6'], 'trust_device' => ['sometimes', 'boolean'], 'device_name' => ['nullable', 'string', 'max:120']]);
        $code = $data['code'];
        $user = $request->user();

        if (! $user->two_factor_secret) {
            return response()->json(['error' => ['message' => 'Configure o 2FA antes de confirmar o código.']], 409);
        }

        // verifyKeyNewer recusa reusar um código já aceito (proteção contra repetição).
        $cacheKey = "2fa:last-timestamp:{$user->id}";
        $timestamp = app('pragmarx.google2fa')->verifyKeyNewer($user->two_factor_secret, $code, (int) Cache::get($cacheKey, 0));
        if (! is_int($timestamp)) {
            return response()->json(['error' => ['message' => 'Código inválido. Tente novamente.']], 401);
        }
        Cache::put($cacheKey, $timestamp, now()->addMinutes(5));

        $firstActivation = ! $user->isTwoFactorEnabled();
        if ($firstActivation) {
            $user->forceFill(['two_factor_enabled' => true])->save();
        }

        // Por padrão o aparelho passa a ser confiável por 30 dias; o usuário pode recusar.
        // Master nunca tem aparelho confiável (D27).
        $deviceToken = ! $user->is_admin && $request->boolean('trust_device', true)
            ? Device::trust($user, $request->input('device_name') ?? $request->userAgent())
            : null;

        return response()->json([
            'token' => $this->upgradeToken($request, $user),
            'requires_2fa' => false,
            'device_token' => $deviceToken,
            'is_admin' => (bool) $user->is_admin,
            'trusted_days' => $deviceToken ? Device::TRUST_DAYS : null,
            'message' => $firstActivation ? '2FA ativado com sucesso. Guarde os códigos de recuperação.' : null,
        ]);
    }

    public function recovery(Request $request)
    {
        $code = $request->validate(['recovery_code' => ['required', 'string', 'max:32']])['recovery_code'];
        $user = $request->user();

        if (! $user->isTwoFactorEnabled()) {
            return response()->json(['error' => ['message' => 'O 2FA ainda não foi ativado.']], 409);
        }

        $used = DB::transaction(function () use ($user, $code) {
            $user = User::lockForUpdate()->find($user->id);
            $hashes = json_decode($user->recovery_codes ?? '[]', true) ?: [];
            foreach ($hashes as $i => $hash) {
                if (Hash::check($code, $hash)) {
                    unset($hashes[$i]);
                    $user->forceFill(['recovery_codes' => json_encode(array_values($hashes))])->save();

                    return true;
                }
            }

            return false;
        });

        if (! $used) {
            return response()->json(['error' => ['message' => 'Código de recuperação inválido.']], 401);
        }

        return response()->json([
            'token' => $this->upgradeToken($request, $user),
            'requires_2fa' => false,
            'is_admin' => (bool) $user->is_admin,
            'message' => 'Acesso autorizado por código de recuperação. Esse código não vale mais.',
        ]);
    }

    /** Troca o token provisório por um token completo; o provisório deixa de existir. */
    private function upgradeToken(Request $request, User $user): string
    {
        $request->user()->currentAccessToken()->delete();

        return TwoFactorTokens::issueFull($user);
    }

    private function generateRecoveryCodes(): array
    {
        return array_map(fn () => bin2hex(random_bytes(5)), range(1, self::RECOVERY_CODES));
    }
}
