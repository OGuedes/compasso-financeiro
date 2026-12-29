<?php

namespace App\Services;

use App\Core\HttpException;
use App\Core\Validator;
use App\Models\Income;

final class IncomeService
{
    public function save(array $input): array
    {
        $description = trim((string) ($input['descricao'] ?? 'Salário'));
        $errors = [];
        if ($description === '' || mb_strlen($description) > 150) {
            $errors['descricao'] = 'Informe uma descrição com até 150 caracteres.';
        }
        if (! Validator::positiveNumber($input['valor'] ?? null, true)) {
            $errors['valor'] = 'Informe um valor maior ou igual a zero.';
        }
        if (! Validator::month($input['mes_referencia'] ?? null)) {
            $errors['mes_referencia'] = 'Use o formato YYYY-MM.';
        }
        Validator::throwIf($errors);

        $income = Income::updateOrCreate(
            ['description' => $description, 'month_reference' => $input['mes_referencia']],
            ['amount_cents' => (int) $input['valor']],
        );

        return [
            'id' => $income->id,
            'descricao' => $income->description,
            'valor' => $income->amount_cents,
            'mes_referencia' => $income->month_reference,
        ];
    }

    public function list(string $month): array
    {
        return Income::byMonth(Validator::requireMonth($month))->get()->map(fn (Income $i) => [
            'id' => $i->id,
            'descricao' => $i->description,
            'valor' => $i->amount_cents,
            'mes_referencia' => $i->month_reference,
        ])->all();
    }
}
