<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Valores fiscais por ano — a confirmar com fonte oficial. */
#[Fillable(['year', 'minimum_wage_cents', 'mei_inss_percent', 'mei_icms_cents', 'mei_iss_cents', 'mei_annual_limit_cents', 'limit_alert_percent', 'das_due_day'])]
class FiscalConfig extends Model
{
    protected $table = 'fiscal_config';

    protected function casts(): array
    {
        return [
            'year' => 'integer', 'minimum_wage_cents' => 'integer', 'mei_inss_percent' => 'string',
            'mei_icms_cents' => 'integer', 'mei_iss_cents' => 'integer', 'mei_annual_limit_cents' => 'integer',
            'limit_alert_percent' => 'integer', 'das_due_day' => 'integer',
        ];
    }
}
