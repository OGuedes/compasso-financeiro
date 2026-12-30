<?php

namespace App\Services;

use App\Core\HttpException;
use App\Core\Validator;
use App\Models\Category;

final class CategoryService
{
    public function list(): array
    {
        return Category::all()->map(fn (Category $c) => [
            'id' => $c->id,
            'nome' => $c->name,
        ])->all();
    }

    public function create(array $input): array
    {
        $name = trim((string) ($input['nome'] ?? ''));
        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['nome'] = 'Informe um nome com até 100 caracteres.';
        }
        Validator::throwIf($errors);
        if (Category::existsByName($name)) {
            throw new HttpException(422, 'Dados inválidos.', ['nome' => 'Esta categoria já existe.']);
        }
        $category = Category::create(['name' => $name]);
        return ['id' => $category->id, 'nome' => $category->name];
    }
}
