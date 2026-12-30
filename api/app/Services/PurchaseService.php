<?php

namespace App\Services;

use App\Core\HttpException;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Purchase;

final class PurchaseService
{
    public function create(array $input): array
    {
        $purchase = Purchase::create($this->validate($input));
        return $this->present($purchase);
    }

    public function list(string $month): array
    {
        return Purchase::byMonth($month)->get()->map(fn (Purchase $p) => $this->present($p))->all();
    }

    public function update(int $id, array $input): array
    {
        $current = Purchase::find($id);
        if ($current === null) {
            throw new HttpException(404, 'Compra não encontrada.');
        }
        return $current->update($this->validate(array_merge($current->toArray(), $input)))
            ? $this->present($current->refresh())
            : throw new HttpException(404, 'Compra não encontrada.');
    }

    public function delete(int $id): void
    {
        if (! Purchase::destroy($id)) {
            throw new HttpException(404, 'Compra não encontrada.');
        }
    }

    private function validate(array $input): array
    {
        $name = trim((string) ($input['nome'] ?? $input['name'] ?? ''));
        $categoryId = ($input['categoria_id'] ?? null) === '' ? null : ($input['categoria_id'] ?? null);
        $note = trim((string) ($input['observacao'] ?? ''));
        $errors = [];
        if ($name === '' || mb_strlen($name) > 150) {
            $errors['nome'] = 'Informe um nome com até 150 caracteres.';
        }
        if (! Validator::positiveNumber($input['valor'] ?? null)) {
            $errors['valor'] = 'Informe um valor maior que zero.';
        }
        if (! Validator::date($input['data'] ?? null)) {
            $errors['data'] = 'Use uma data válida no formato YYYY-MM-DD.';
        }
        if ($categoryId !== null && (filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false || Category::find((int) $categoryId) === null)) {
            $errors['categoria_id'] = 'Categoria não encontrada.';
        }
        Validator::throwIf($errors);

        return [
            'name' => $name,
            'amount_cents' => (int) round((float) $input['valor']),
            'date' => $input['data'],
            'categoria_id' => $categoryId === null ? null : (int) $categoryId,
            'observacao' => $note === '' ? null : $note,
        ];
    }

    private function present(Purchase $p): array
    {
        return [
            'id' => $p->id,
            'nome' => $p->name,
            'valor' => $p->amount_cents,
            'data' => $p->date,
            'categoria_id' => $p->category_id,
            'categoria_nome' => $p->category?->name,
            'observacao' => $p->observation,
        ];
    }
}
