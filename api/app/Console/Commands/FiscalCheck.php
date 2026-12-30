<?php

namespace App\Console\Commands;

use App\Models\FiscalConfig;
use Illuminate\Console\Command;

/**
 * Lembrete anual: o salário mínimo muda todo ano (decreto de fim de dezembro).
 * A partir de 1º de dezembro avisa se o próximo ano não foi cadastrado e confirmado,
 * e a qualquer momento se o ano atual está faltando ou sem confirmação.
 * Hoje vai para o log; quando existir o admin master, vira aviso no painel dele.
 */
class FiscalCheck extends Command
{
    protected $signature = 'fiscal:check';

    protected $description = 'Avisa sobre valores fiscais do MEI faltando ou a confirmar';

    public function handle(): int
    {
        $issues = array_column(FiscalConfig::healthIssues(), 'message');

        foreach ($issues as $issue) {
            logger()->warning("[fiscal:check] {$issue}");
            $this->warn($issue);
        }
        if (! $issues) {
            $this->info('Valores fiscais em dia.');
        }

        return self::SUCCESS;
    }
}
