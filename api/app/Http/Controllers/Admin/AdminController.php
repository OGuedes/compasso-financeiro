<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\FiscalConfig;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Painel do master (D27). Sem dados financeiros de usuários: só avisos, valores fiscais,
 * lista de contas e o registro das ações do próprio master.
 */
class AdminController extends Controller
{
    public function overview(Request $request)
    {
        return response()->json([
            'notices' => FiscalConfig::healthIssues(),
            'counts' => [
                'users' => User::where('is_admin', false)->count(),
                'users_2fa' => User::where('is_admin', false)->where('two_factor_enabled', true)->count(),
                'profiles_pf' => Profile::withoutGlobalScopes()->where('type', 'pf')->count(),
                'profiles_pj' => Profile::withoutGlobalScopes()->where('type', 'pj')->count(),
            ],
            'me' => $request->user()->only('id', 'name', 'email'),
        ]);
    }

    public function users(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $page = User::query()
            ->where('is_admin', false)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->whereRaw('lower(email) like ?', ['%' . mb_strtolower($q) . '%'])->orWhereRaw('lower(name) like ?', ['%' . mb_strtolower($q) . '%'])))
            ->withCount([
                'profiles as profiles_pf' => fn ($p) => $p->withoutGlobalScopes()->where('type', 'pf'),
                'profiles as profiles_pj' => fn ($p) => $p->withoutGlobalScopes()->where('type', 'pj'),
            ])
            ->latest()
            ->paginate(50, ['id', 'name', 'email', 'email_verified_at', 'two_factor_enabled', 'blocked_at', 'created_at']);

        AdminAuditLog::record($request, 'users.list', null, array_filter(['q' => $q, 'page' => $page->currentPage()]));

        return response()->json([
            'data' => $page->getCollection()->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'email_verified' => $u->email_verified_at !== null,
                'two_factor_enabled' => (bool) $u->two_factor_enabled,
                'profiles_pf' => $u->profiles_pf,
                'profiles_pj' => $u->profiles_pj,
                'blocked' => $u->blocked_at !== null,
                'created_at' => $u->created_at?->toIso8601String(),
            ]),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }

    /** Ações sobre a conta (D28). Nunca sobre outro master. */
    public function block(Request $request, User $user)
    {
        $this->assertManageable($user);
        $user->forceFill(['blocked_at' => now()])->save();
        $user->tokens()->delete();
        $user->devices()->delete();
        AdminAuditLog::record($request, 'user.block', (string) $user->id, ['email' => $user->email]);

        return response()->json(['blocked' => true]);
    }

    public function unblock(Request $request, User $user)
    {
        $this->assertManageable($user);
        $user->forceFill(['blocked_at' => null])->save();
        AdminAuditLog::record($request, 'user.unblock', (string) $user->id, ['email' => $user->email]);

        return response()->json(['blocked' => false]);
    }

    public function resetTwoFactor(Request $request, User $user)
    {
        $this->assertManageable($user);
        $user->forceFill(['two_factor_enabled' => false, 'two_factor_secret' => null, 'recovery_codes' => null])->save();
        $user->tokens()->delete();
        $user->devices()->delete();
        AdminAuditLog::record($request, 'user.reset_2fa', (string) $user->id, ['email' => $user->email]);

        return response()->json(['two_factor_enabled' => false]);
    }

    public function revokeSessions(Request $request, User $user)
    {
        $this->assertManageable($user);
        $count = $user->tokens()->count();
        $user->tokens()->delete();
        $user->devices()->delete();
        AdminAuditLog::record($request, 'user.revoke_sessions', (string) $user->id, ['email' => $user->email, 'sessions' => $count]);

        return response()->json(['revoked' => $count]);
    }

    private function assertManageable(User $user): void
    {
        if ($user->is_admin) {
            throw new \App\Core\HttpException(403, 'Contas de administrador não são gerenciadas por aqui.');
        }
    }

    public function fiscalIndex()
    {
        return response()->json(FiscalConfig::orderByDesc('year')->get()->map(fn ($c) => $this->presentFiscal($c)));
    }

    /** Cria ou edita um ano. Editar tira a confirmação, a menos que venha confirm=true. */
    public function fiscalUpdate(Request $request, int $year)
    {
        abort_unless($year >= 2020 && $year <= 2100, 404);
        $data = $request->validate([
            'minimum_wage_cents' => ['required', 'integer', 'min:1'],
            'mei_inss_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'mei_icms_cents' => ['required', 'integer', 'min:0'],
            'mei_iss_cents' => ['required', 'integer', 'min:0'],
            'mei_annual_limit_cents' => ['required', 'integer', 'min:1'],
            'limit_alert_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'das_due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'confirm' => ['sometimes', 'boolean'],
        ]);
        $confirm = (bool) ($data['confirm'] ?? false);
        unset($data['confirm']);

        $config = FiscalConfig::firstOrNew(['year' => $year]);
        $before = $config->exists ? $config->only(array_keys($data)) : null;
        $config->fill($data);
        $config->confirmed_at = $confirm ? now() : null;
        $config->save();

        AdminAuditLog::record($request, $before ? 'fiscal.update' : 'fiscal.create', (string) $year, ['before' => $before, 'after' => $data, 'confirmed' => $confirm]);

        return response()->json($this->presentFiscal($config->refresh()));
    }

    public function fiscalConfirm(Request $request, int $year)
    {
        $config = FiscalConfig::where('year', $year)->firstOrFail();
        $config->forceFill(['confirmed_at' => now()])->save();
        AdminAuditLog::record($request, 'fiscal.confirm', (string) $year);

        return response()->json($this->presentFiscal($config));
    }

    public function audit(Request $request)
    {
        $action = (string) $request->query('action', '');
        $page = AdminAuditLog::query()
            ->when($action !== '', fn ($q) => $q->where('action', 'like', $action . '%'))
            ->latest('id')
            ->paginate(50, ['id', 'user_id', 'action', 'target', 'meta', 'ip', 'created_at']);

        return response()->json([
            'data' => $page->items(),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }

    private function presentFiscal(FiscalConfig $c): array
    {
        return $c->only('year', 'minimum_wage_cents', 'mei_inss_percent', 'mei_icms_cents', 'mei_iss_cents', 'mei_annual_limit_cents', 'limit_alert_percent', 'das_due_day')
            + ['confirmed_at' => $c->confirmed_at?->toIso8601String()];
    }
}
