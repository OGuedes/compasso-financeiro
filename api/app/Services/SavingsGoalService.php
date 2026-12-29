<?php

namespace App\Services;

use App\Core\HttpException;
use App\Core\Validator;
use App\Models\SavingsGoal;

final class SavingsGoalService
{
    public function get(string $month): array
    {
        Validator::requireMonth($month);
        $goal = SavingsGoal::byMonth($month)->first();
        if ($goal === null) {
            return ['id' => null, 'mes_referencia' => $month, 'percentual' => 20.0, 'padrao' => true];
        }
        return ['id' => $goal->id, 'mes_referencia' => $goal->month_reference, 'percentual' => (float) $goal->percentage, 'padrao' => false];
    }

    public function save(array $input): array
    {
        $errors = [];
        if (! Validator::month($input['mes_referencia'] ?? null)) {
            $errors['mes_referencia'] = 'Use o formato YYYY-MM.';
        }
        if (! is_numeric($input['percentual'] ?? null) || (float) $input['percentual'] < 0 || (float) $input['percentual'] > 100) {
            $errors['percentual'] = 'Informe um percentual entre 0 e 100.';
        }
        Validator::throwIf($errors);

        SavingsGoal::updateOrCreate(
            ['month_reference' => $input['mes_referencia']],
            ['percentage' => (float) round((float) $input['percentual'], 2)],
        );

        return $this->get($input['mes_referencia']);
    }
}
