<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => 'sometimes|string|max:100',
            'type' => 'sometimes|in:pf,pj',
            'cpf' => 'sometimes|string|max:14',
            'cnpj' => 'sometimes|string|max:18',
        ];

        if ($this->isMethod('post')) {
            $rules['name'] = 'required|string|max:100';
            $rules['type'] = 'required|in:pf,pj';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome do perfil.',
            'type.required' => 'Informe o tipo do perfil (pf ou pj).',
            'type.in' => 'O tipo deve ser pf ou pj.',
        ];
    }
}
