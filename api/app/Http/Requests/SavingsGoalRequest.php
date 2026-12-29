<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavingsGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mes_referencia' => 'required|string',
            'percentual' => 'required|numeric|between:0,100',
        ];
    }

    public function messages(): array
    {
        return [
            'mes_referencia.required' => 'Informe o mês de referência.',
            'percentual.required' => 'Informe o percentual da meta.',
            'percentual.between' => 'O percentual deve ser entre 0 e 100.',
        ];
    }
}
