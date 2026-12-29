<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:150',
            'valor' => 'required|numeric|min:0',
            'data' => 'required|date_format:Y-m-d',
            'categoria_id' => 'nullable|integer|exists:categories,id',
            'observacao' => 'sometimes|string',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Informe o nome da compra.',
            'valor.required' => 'Informe o valor.',
            'data.required' => 'Informe a data da compra.',
            'data.date_format' => 'Use o formato YYYY-MM-DD.',
        ];
    }
}
