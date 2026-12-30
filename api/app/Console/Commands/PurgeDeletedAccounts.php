<?php

namespace App\Console\Commands;

use App\Models\AccessLog;
use App\Models\AdminAuditLog;
use App\Models\Attachment;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Apaga de verdade as contas pedidas para exclusão há mais de 30 dias (spec 11, seção 8).
 * Arquivos dos comprovantes saem do disco; dados por perfil caem em cascata;
 * o registro de acessos fica, anonimizado (sem dono, IP nem navegador).
 */
class PurgeDeletedAccounts extends Command
{
    protected $signature = 'accounts:purge';

    protected $description = 'Apaga as contas cujo prazo de exclusão (30 dias) terminou';

    public function handle(): int
    {
        $limit = now()->subDays(config('legal.deletion_grace_days'));
        $users = User::whereNotNull('deletion_requested_at')->where('deletion_requested_at', '<=', $limit)->get();

        foreach ($users as $user) {
            $profileIds = Profile::withoutGlobalScopes()->where('user_id', $user->id)->pluck('id');
            $files = Attachment::withoutGlobalScopes()->whereIn('profile_id', $profileIds)->get(['disk', 'file_path']);

            DB::transaction(function () use ($user, $profileIds) {
                AccessLog::where('user_id', $user->id)->orWhereIn('profile_id', $profileIds)
                    ->update(['user_id' => null, 'profile_id' => null, 'ip' => null, 'user_agent' => null]);
                AdminAuditLog::where('target', (string) $user->id)->where('action', 'like', 'user.%')->update(['meta' => null, 'target' => 'conta excluída']);
                Profile::withoutGlobalScopes()->whereIn('id', $profileIds)->delete();
                $user->tokens()->delete();
                $user->delete();
            });

            foreach ($files as $file) {
                Storage::disk($file->disk ?: 'local')->delete($file->file_path);
            }

            logger()->info("[accounts:purge] conta {$user->id} apagada ({$files->count()} arquivo(s)).");
            $this->line("Conta {$user->id} apagada.");
        }

        $this->info($users->count() . ' conta(s) apagada(s).');

        return self::SUCCESS;
    }
}
