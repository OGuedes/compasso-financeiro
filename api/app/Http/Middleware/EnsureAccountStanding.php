<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Conta em dia (T-101): sem exclusão pendente e com os termos atuais aceitos.
 * Fora disso a pessoa só usa /account (aceitar, exportar, excluir ou cancelar a exclusão).
 */
class EnsureAccountStanding
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->is_admin) {
            return $next($request);
        }

        if ($user->deletion_requested_at) {
            return response()->json(['error' => [
                'code' => 'account_frozen',
                'message' => 'Esta conta está marcada para exclusão. Cancele a exclusão para voltar a usar.',
                'deletion_scheduled_for' => $user->deletionScheduledFor()->toIso8601String(),
            ]], 423);
        }

        if (! $user->acceptedCurrentTerms()) {
            return response()->json(['error' => [
                'code' => 'terms_required',
                'message' => 'Os termos de uso e a política de privacidade mudaram. Aceite a nova versão para continuar.',
            ]], 428);
        }

        return $next($request);
    }
}
