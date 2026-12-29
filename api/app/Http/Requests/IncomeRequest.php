<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IncomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'descricao' => 'sometimes|string|max:150',
            'valor' => 'sometimes|numeric|min:0',
            'mes_referencia' => 'sometimes|string',
        ];
    }

    public function messages(): array
    {
        return [
            'valor.numeric' => 'Informe um valor numérico.',
        ];
    }
}
