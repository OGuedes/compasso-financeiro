<?php

namespace App\Http\Controllers\Admin;

use App\Core\HttpException;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Profile;
use App\Models\User;
use App\Services\DebtService;
use App\Services\ExpenseService;
use App\Services\IncomeService;
use App\Services\PurchaseService;
use App\Services\SummaryService;
use Illuminate\Http\Request;

/**
 * Dados de um usuário vistos pelo master (D28): só leitura, com motivo obrigatório
 * e cada abertura registrada. Antes de usuários reais, precisa constar nos termos de uso.
 */
class AdminUserDataController extends Controller
{
    /** Conta e perfis (sem valores). Registrado. */
    public function show(Request $request, User $user)
    {
        AdminAuditLog::record($request, 'user.show', (string) $user->id, ['email' => $user->email]);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => (bool) $user->is_admin,
            'email_verified' => $user->email_verified_at !== null,
            'two_factor_enabled' => (bool) $user->two_factor_enabled,
            'blocked' => $user->blocked_at !== null,
            'created_at' => $user->created_at?->toIso8601String(),
            'sessions' => $user->tokens()->count(),
            'trusted_devices' => $user->devices()->count(),
            'profiles' => Profile::withoutGlobalScopes()->where('user_id', $user->id)->orderBy('id')
                ->get(['id', 'type', 'name', 'is_active', 'created_at'])
                ->map(fn ($p) => $p->only('id', 'type', 'name', 'is_active') + ['created_at' => $p->created_at?->toIso8601String()]),
        ]);
    }

    /** Lançamentos de um perfil num mês, só leitura. Motivo obrigatório. */
    public function view(Request $request, User $user, int $profile)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:300'],
            'mes' => ['required', 'date_format:Y-m'],
        ], [
            'reason.required' => 'Informe o motivo do acesso.',
            'reason.min' => 'Descreva o motivo com pelo menos 10 caracteres.',
        ]);

        $owned = Profile::withoutGlobalScopes()->where('id', $profile)->where('user_id', $user->id)->first();
        if (! $owned) {
            throw new HttpException(404, 'Perfil não encontrado para este usuário.');
        }

        AdminAuditLog::record($request, 'user.view_data', (string) $user->id, [
            'email' => $user->email, 'profile_id' => $owned->id, 'month' => $data['mes'], 'reason' => $data['reason'],
        ]);

        // Os serviços leem o perfil corrente pelo escopo: aponta para o perfil do usuário só nesta leitura.
        $previous = app()->bound('current_profile_id') ? app('current_profile_id') : null;
        app()->instance('current_profile_id', $owned->id);
        try {
            $month = $data['mes'];

            return response()->json([
                'profile' => $owned->only('id', 'type', 'name'),
                'month' => $month,
                'summary' => app(SummaryService::class)->get($month),
                'incomes' => app(IncomeService::class)->list($month),
                'expenses' => app(ExpenseService::class)->list($month, 'valor', 'desc'),
                'purchases' => app(PurchaseService::class)->list($month),
                'debts' => app(DebtService::class)->list('all'),
                'read_only' => true,
            ]);
        } finally {
            $previous === null ? app()->forgetInstance('current_profile_id') : app()->instance('current_profile_id', $previous);
        }
    }
}
