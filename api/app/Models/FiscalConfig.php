<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Valores fiscais por ano; confirmed_at vazio = valores a confirmar com fonte oficial. */
#[Fillable(['year', 'minimum_wage_cents', 'mei_inss_percent', 'mei_icms_cents', 'mei_iss_cents', 'mei_annual_limit_cents', 'limit_alert_percent', 'das_due_day', 'confirmed_at'])]
class FiscalConfig extends Model
{
    /** Config do ano ou, se faltar, a do ano anterior mais recente (com fallback_from preenchido). */
    public static function forYear(int $year): ?self
    {
        $config = static::firstWhere('year', $year) ?? static::where('year', '<', $year)->orderByDesc('year')->first();
        if ($config && $config->year !== $year) {
            $config->fallback_for = $year;
        }

        return $config;
    }

    public ?int $fallback_for = null;

    /** Pendências dos valores fiscais (usado pelo fiscal:check e pelo painel do master). */
    public static function healthIssues(): array
    {
        $year = (int) now()->year;
        $issues = [];
        foreach (now()->month === 12 ? [$year, $year + 1] : [$year] as $y) {
            $config = static::firstWhere('year', $y);
            if (! $config) {
                $issues[] = ['year' => $y, 'kind' => 'missing', 'message' => "Valores fiscais de {$y} não cadastrados (o app está usando os do ano anterior)."];
            } elseif (! $config->confirmed_at) {
                $issues[] = ['year' => $y, 'kind' => 'unconfirmed', 'message' => "Valores fiscais de {$y} cadastrados mas não confirmados."];
            }
        }

        return $issues;
    }

    protected $table = 'fiscal_config';

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'year' => 'integer', 'minimum_wage_cents' => 'integer', 'mei_inss_percent' => 'string',
            'mei_icms_cents' => 'integer', 'mei_iss_cents' => 'integer', 'mei_annual_limit_cents' => 'integer',
            'limit_alert_percent' => 'integer', 'das_due_day' => 'integer',
        ];
    }
}
