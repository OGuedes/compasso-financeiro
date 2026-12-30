<?php

namespace App\Http\Controllers\Account;

use App\Core\HttpException;
use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Services\AccountExportService;
use App\Support\StepUp;
use Illuminate\Http\Request;

/** Conta e LGPD (T-101): termos, exportação, exclusão com 30 dias e cancelamento. */
class AccountController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'terms' => [
                'version' => config('legal.terms_version'),
                'accepted' => $user->is_admin || $user->acceptedCurrentTerms(),
                'changes_summary' => config('legal.changes_summary'),
            ],
            'deletion' => $user->deletion_requested_at ? [
                'requested_at' => $user->deletion_requested_at->toIso8601String(),
                'scheduled_for' => $user->deletionScheduledFor()->toIso8601String(),
            ] : null,
            'grace_days' => config('legal.deletion_grace_days'),
        ]);
    }

    public function acceptTerms(Request $request)
    {
        $request->validate(['version' => ['required', 'string']]);
        if ($request->input('version') !== config('legal.terms_version')) {
            throw new HttpException(409, 'Os termos mudaram enquanto você lia. Recarregue a página.');
        }
        $user = $request->user();
        if (! $user->acceptedCurrentTerms()) {
            $user->acceptTerms($request);
        }

        return response()->json(['accepted' => true, 'version' => config('legal.terms_version')]);
    }

    public function export(Request $request, AccountExportService $service)
    {
        $user = $request->user();
        StepUp::require($user, $request->input('code'));
        $this->log($request, 'account.export');

        $name = 'compasso-dados-' . now()->format('Y-m-d') . '.json';

        return response()->json($service->build($user), 200, [
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    public function requestDeletion(Request $request)
    {
        $user = $request->user();
        if ($user->is_admin) {
            throw new HttpException(403, 'A conta de administrador não é excluída por aqui.');
        }
        if ($user->deletion_requested_at) {
            throw new HttpException(409, 'A exclusão já foi pedida.');
        }
        if ($request->input('confirm') !== 'EXCLUIR') {
            throw new HttpException(422, 'Digite EXCLUIR para confirmar.', ['confirm' => ['Digite EXCLUIR para confirmar.']]);
        }
        StepUp::require($user, $request->input('code'));

        $user->forceFill(['deletion_requested_at' => now()])->save();
        $this->log($request, 'account.deletion_requested');
        // Congela: sai de todos os aparelhos, menos desta sessão (para ver a confirmação).
        $user->devices()->delete();
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json([
            'scheduled_for' => $user->deletionScheduledFor()->toIso8601String(),
            'message' => 'Conta marcada para exclusão. Entre de novo em até ' . config('legal.deletion_grace_days') . ' dias se quiser desistir.',
        ]);
    }

    public function cancelDeletion(Request $request)
    {
        $user = $request->user();
        if (! $user->deletion_requested_at) {
            throw new HttpException(409, 'Não há exclusão pendente.');
        }
        $user->forceFill(['deletion_requested_at' => null])->save();
        $this->log($request, 'account.deletion_cancelled');

        return response()->json(['message' => 'Exclusão cancelada. Sua conta voltou ao normal.']);
    }

    private function log(Request $request, string $action): void
    {
        AccessLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'resource_type' => 'account',
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
