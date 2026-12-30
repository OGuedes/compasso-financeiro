<?php

namespace App\Services;

use App\Core\HttpException;
use App\Core\Validator;
use App\Models\Category;
use App\Models\Expense;

final class ExpenseService
{
    public function create(array $input): array
    {
        $expense = Expense::create($this->validate($input));
        return $this->present($expense);
    }

    public function list(string $month, string $sort, string $order): array
    {
        Validator::requireMonth($month);
        if (! in_array($sort, ['valor', 'nome'], true)) {
            throw new HttpException(422, 'Ordenação inválida.', ['sort' => 'Use valor ou nome.']);
        }
        if (! in_array($order, ['asc', 'desc'], true)) {
            throw new HttpException(422, 'Ordenação inválida.', ['order' => 'Use asc ou desc.']);
        }
        $column = $sort === 'nome' ? 'name' : 'amount_cents';
        return Expense::byMonth($month)->orderBy($column, $order)->orderBy('id')->get()->map(fn (Expense $e) => $this->present($e))->all();
    }

    public function update(int $id, array $input): array
    {
        $current = Expense::find($id);
        if ($current === null) {
            throw new HttpException(404, 'Gasto fixo não encontrado.');
        }
        return $current->update($this->validate(array_merge($current->toArray(), $input)))
            ? $this->present($current->refresh())
            : throw new HttpException(404, 'Gasto fixo não encontrado.');
    }

    public function togglePaid(int $id): array
    {
        $expense = Expense::find($id);
        if ($expense === null) {
            throw new HttpException(404, 'Gasto fixo não encontrado.');
        }
        $expense->update(['paid' => ! $expense->paid]);
        return $this->present($expense->refresh());
    }

    public function delete(int $id): void
    {
        if (! Expense::destroy($id)) {
            throw new HttpException(404, 'Gasto fixo não encontrado.');
        }
    }

    public function copy(array $input): array
    {
        $from = $input['de'] ?? null;
        $to = $input['para'] ?? null;
        $errors = [];
        if (! Validator::month($from)) {
            $errors['de'] = 'Use o formato YYYY-MM.';
        }
        if (! Validator::month($to)) {
            $errors['para'] = 'Use o formato YYYY-MM.';
        }
        if ($from === $to) {
            $errors['para'] = 'O mês de destino deve ser diferente da origem.';
        }
        Validator::throwIf($errors);

        $source = Expense::byMonth($from)->where('recurring', true)->get();
        $existingNames = Expense::byMonth($to)->pluck('name')->all();
        $copied = 0;
        foreach ($source as $expense) {
            if (in_array($expense->name, $existingNames, true)) {
                continue;
            }
            Expense::create([
                'name' => $expense->name,
                'amount_cents' => $expense->amount_cents,
                'paid' => false,
                'due_day' => $expense->due_day,
                'category_id' => $expense->category_id,
                'month_reference' => $to,
                'recurring' => true,
            ]);
            $existingNames[] = $expense->name;
            $copied++;
        }
        return ['copiados' => $copied, 'de' => $from, 'para' => $to];
    }

    public function alerts(): array
    {
        $today = new \DateTimeImmutable();
        $limit = (clone $today)->modify('+5 days');
        $rows = Expense::where('paid', false)->whereNotNull('due_day')->get();
        $result = [];
        foreach ($rows as $row) {
            $due = \DateTimeImmutable::createFromFormat('Y-m-d', $row->month_reference . '-' . str_pad((int) $row->due_day, 2, '0'));
            if ($due === false || $due < $today || $due > $limit) {
                continue;
            }
            $result[] = array_merge($this->present($row), [
                'data_vencimento' => $due->format('Y-m-d'),
                'dias_restantes' => (int) $today->diff($due)->format('%r%a'),
            ]);
        }
        usort($result, fn (array $a, array $b) => strcmp($a['data_vencimento'], $b['data_vencimento']));
        return $result;
    }

    private function validate(array $input): array
    {
        $name = trim((string) ($input['nome'] ?? $input['name'] ?? ''));
        $categoryId = ($input['categoria_id'] ?? null) === '' ? null : ($input['categoria_id'] ?? null);
        $dueDay = ($input['dia_vencimento'] ?? null) === '' ? null : ($input['dia_vencimento'] ?? null);
        $errors = [];
        if ($name === '' || mb_strlen($name) > 150) {
            $errors['nome'] = 'Informe um nome com até 150 caracteres.';
        }
        if (! Validator::positiveNumber($input['valor'] ?? $input['amount_cents'] ?? null)) {
            $errors['valor'] = 'Informe um valor maior que zero.';
        }
        if (! Validator::month($input['mes_referencia'] ?? $input['month_reference'] ?? null)) {
            $errors['mes_referencia'] = 'Use o formato YYYY-MM.';
        }
        if ($dueDay !== null && filter_var($dueDay, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 31]]) === false) {
            $errors['dia_vencimento'] = 'Informe um dia entre 1 e 31.';
        }
        if ($categoryId !== null && (filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false || Category::find((int) $categoryId) === null)) {
            $errors['categoria_id'] = 'Categoria não encontrada.';
        }
        Validator::throwIf($errors);

        return [
            'name' => $name,
            'amount_cents' => (int) round((float) ($input['valor'] ?? $input['amount_cents'] ?? 0)),
            'pago' => filter_var($input['pago'] ?? false, FILTER_VALIDATE_BOOL),
            'due_day' => $dueDay === null ? null : (int) $dueDay,
            'category_id' => $categoryId === null ? null : (int) $categoryId,
            'month_reference' => $input['mes_referencia'] ?? $input['month_reference'],
            'recurring' => filter_var($input['recorrente'] ?? false, FILTER_VALIDATE_BOOL),
        ];
    }

    private function present(Expense $e): array
    {
        return [
            'id' => $e->id,
            'nome' => $e->name,
            'valor' => $e->amount_cents,
            'pago' => $e->paid,
            'dia_vencimento' => $e->due_day,
            'categoria_id' => $e->category_id,
            'categoria_nome' => $e->category?->name,
            'mes_referencia' => $e->month_reference,
            'recorrente' => $e->recurring,
        ];
    }
}
