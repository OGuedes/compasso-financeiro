<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'sometimes|string|max:150',
            'valor' => 'required|numeric|min:0',
            'mes_referencia' => 'sometimes|string',
            'dia_vencimento' => 'nullable|integer|min:1|max:31',
            'categoria_id' => 'nullable|integer|exists:categories,id',
            'recorrente' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome do gasto.',
            'valor.required' => 'Informe o valor.',
            'mes_referencia.required' => 'Informe o mês de referência.',
        ];
    }
}
