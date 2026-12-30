<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Tabela pronta; telas e API de rendimentos ficam fora do protótipo. */
#[Fillable(['profile_id', 'source_name', 'source_cnpj', 'year', 'amount_cents'])]
class IrIncomeSource extends Model
{
    use BelongsToProfile;

    protected function casts(): array
    {
        return ['source_cnpj' => 'encrypted', 'year' => 'integer', 'amount_cents' => 'integer'];
    }
}
