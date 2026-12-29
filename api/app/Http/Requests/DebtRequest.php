<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DebtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:150',
            'credor' => 'nullable|string|max:150',
            'valor_total' => 'required|numeric|min:0',
            'total_parcelas' => 'sometimes|integer|min:1|max:600',
            'parcelas_pagas' => 'sometimes|integer|min:0|max:600',
            'valor_pago' => 'sometimes|numeric|min:0',
            'dia_vencimento' => 'nullable|integer|min:1|max:31',
            'observacao' => 'sometimes|string',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome da dívida.',
            'valor_total.required' => 'Informe o valor total.',
            'valor_total.numeric' => 'O valor total deve ser numérico.',
        ];
    }
}
