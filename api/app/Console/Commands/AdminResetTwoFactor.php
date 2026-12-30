<?php

namespace App\Console\Commands;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Última saída do master (D27): perdeu celular, códigos de recuperação e não consegue entrar.
 * Só roda dentro do servidor. Zera o 2FA e derruba todas as sessões; na próxima entrada
 * pelo GitHub/Google o app pede para configurar o autenticador de novo.
 */
class AdminResetTwoFactor extends Command
{
    protected $signature = 'admin:reset-2fa {email? : E-mail do master} {--force : Não pedir confirmação}';

    protected $description = 'Zera o 2FA do usuário master para ele configurar de novo';

    public function handle(): int
    {
        $masters = User::where('is_admin', true)->orderBy('id')->get(['id', 'name', 'email']);
        if ($masters->isEmpty()) {
            $this->error('Nenhum usuário master cadastrado.');

            return self::FAILURE;
        }

        $email = $this->argument('email');
        if (! $email) {
            $this->table(['E-mail', 'Nome'], $masters->map(fn ($u) => [$u->email, $u->name]));
            $email = $masters->count() === 1 ? $masters->first()->email : $this->ask('E-mail do master');
        }

        $user = $masters->first(fn ($u) => strcasecmp($u->email, (string) $email) === 0);
        if (! $user) {
            $this->error('Esse e-mail não é de um usuário master.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Zerar o 2FA de {$user->email} e encerrar todas as sessões dele?")) {
            $this->line('Nada foi alterado.');

            return self::SUCCESS;
        }

        $user->forceFill(['two_factor_enabled' => false, 'two_factor_secret' => null, 'recovery_codes' => null])->save();
        $user->tokens()->delete();
        AdminAuditLog::create(['user_id' => $user->id, 'action' => 'cli.reset_2fa', 'target' => $user->email, 'ip' => 'servidor']);
        logger()->warning("[admin:reset-2fa] 2FA do master {$user->email} zerado pelo servidor.");

        $this->info('Pronto. Entre de novo pelo GitHub ou Google: o app vai pedir para configurar o autenticador e mostrar novos códigos de recuperação.');

        return self::SUCCESS;
    }
}
