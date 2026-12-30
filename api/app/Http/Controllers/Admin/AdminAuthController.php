<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\TwoFactorTokens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Login do master com GitHub ou Google (D27).
 * 1) redirect: devolve a URL do provedor (state guardado no cache).
 * 2) callback: confere state e lista de masters, e manda o navegador de volta com um ticket de uso único (60 s).
 * 3) exchange: troca o ticket por um token provisório; o app então pede o código do autenticador.
 */
class AdminAuthController extends Controller
{
    public function redirect(string $provider)
    {
        $this->assertProvider($provider);
        if (! config("services.{$provider}.client_id") || ! config("services.{$provider}.client_secret")) {
            return response()->json(['error' => ['message' => 'Login com ' . ($provider === 'github' ? 'GitHub' : 'Google') . ' ainda não foi configurado no servidor.']], 503);
        }

        $state = Str::random(40);
        Cache::put("admin_oauth_state:{$state}", $provider, now()->addMinutes(10));
        $driver = Socialite::driver($provider)->stateless()->with(['state' => $state]);
        if ($provider === 'github') {
            $driver->scopes(['read:user', 'user:email']);
        }

        return response()->json(['url' => $driver->redirect()->getTargetUrl()]);
    }

    public function callback(Request $request, string $provider)
    {
        $this->assertProvider($provider);
        $back = fn (string $query) => redirect(config('admin.frontend_url') . '/#/admin?' . $query);

        $state = (string) $request->query('state');
        if ($state === '' || Cache::pull("admin_oauth_state:{$state}") !== $provider) {
            return $back('erro=sessao');
        }

        try {
            $identity = Socialite::driver($provider)->stateless()->user();
        } catch (Throwable $e) {
            report($e);

            return $back('erro=provedor');
        }

        $email = strtolower((string) $identity->getEmail());
        $login = $provider === 'github' ? strtolower((string) $identity->getNickname()) : $email;
        $allowed = $provider === 'github'
            ? in_array($login, config('admin.github_users'), true)
            : in_array($email, config('admin.emails'), true) && (bool) ($identity->user['email_verified'] ?? $identity->user['verified_email'] ?? false);

        if (! $allowed) {
            AdminAuditLog::record($request, 'auth.denied', $provider, ['login' => $login]);

            return $back('erro=nao-autorizado');
        }

        $user = $this->resolveMaster($provider, (string) $identity->getId(), $login, $email, (string) ($identity->getName() ?: $login));
        $ticket = Str::random(48);
        Cache::put("admin_ticket:{$ticket}", $user->id, now()->addSeconds(60));
        AdminAuditLog::record($request, 'auth.provider_ok', $provider, ['login' => $login], $user->id);

        return $back('ticket=' . $ticket);
    }

    public function exchange(Request $request)
    {
        $ticket = (string) $request->validate(['ticket' => ['required', 'string', 'size:48']])['ticket'];
        $userId = Cache::pull("admin_ticket:{$ticket}");
        $user = $userId ? User::find($userId) : null;
        if (! $user || ! $user->is_admin) {
            return response()->json(['error' => ['message' => 'Link de entrada inválido ou expirado. Entre de novo.']], 401);
        }

        return response()->json([
            'token' => TwoFactorTokens::issuePending($user),
            'requires_2fa' => true,
            'two_factor_enabled' => $user->isTwoFactorEnabled(),
        ]);
    }

    /** Conta do master: pela identidade já ligada, senão por e-mail da lista, senão cria. */
    private function resolveMaster(string $provider, string $providerId, string $login, string $email, string $name): User
    {
        $account = SocialAccount::where('provider', $provider)->where('provider_id', $providerId)->first();
        if ($account) {
            $account->user->forceFill(['is_admin' => true])->save();

            return $account->user;
        }

        $user = ($email !== '' ? User::whereRaw('lower(email) = ?', [$email])->where('is_admin', true)->first() : null)
            ?? User::where('is_admin', true)->whereIn(DB::raw('lower(email)'), config('admin.emails') ?: ['-'])->first();

        if (! $user) {
            // Conta comum com o mesmo e-mail continua separada: o master ganha um e-mail interno.
            $free = $email !== '' && ! User::whereRaw('lower(email) = ?', [$email])->exists();
            $user = User::create([
                'name' => $name,
                'email' => $free ? $email : "{$login}@{$provider}.admin.local",
                'password' => Hash::make(Str::random(64)), // nunca usada: master não entra por senha
            ]);
            $user->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();
        }

        SocialAccount::create(['user_id' => $user->id, 'provider' => $provider, 'provider_id' => $providerId, 'login' => $login]);

        return $user;
    }

    private function assertProvider(string $provider): void
    {
        abort_unless(in_array($provider, config('admin.providers'), true), 404);
    }
}
