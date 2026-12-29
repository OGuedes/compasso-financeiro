<?php

namespace App\Services;

use App\Core\HttpException;
use App\Core\Validator;
use App\Models\Debt;

final class DebtService
{
    public function list(string $status): array
    {
        if (! in_array($status, ['all', 'open', 'paid'], true)) {
            throw new HttpException(422, 'Filtro inválido.', ['status' => 'Use all, open ou paid.']);
        }
        $query = Debt::query();
        if ($status === 'open') {
            $query->where('amount_paid_cents', '<', 'total_amount_cents')
                ->where('installments_paid', '<', 'total_installments');
        } elseif ($status === 'paid') {
            $query->where(function ($q) {
                $q->where('amount_paid_cents', '>=', 'total_amount_cents')
                    ->orWhere('installments_paid', '>=', 'total_installments');
            });
        }
        return $query->orderByRaw('(amount_paid_cents >= total_amount_cents OR installments_paid >= total_installments) DESC')
            ->orderBy('due_day')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Debt $d) => $this->present($d))->all();
    }

    public function create(array $input): array
    {
        return $this->present(Debt::create($this->validate($input)));
    }

    public function update(int $id, array $input): array
    {
        $current = Debt::find($id);
        if ($current === null) {
            throw new HttpException(404, 'Dívida não encontrada.');
        }
        return $this->present($current->update($this->validate(array_merge($current->toArray(), $input)))
            ? $current->refresh()
            : throw new HttpException(404, 'Dívida não encontrada.'));
    }

    public function payInstallment(int $id): array
    {
        $current = Debt::find($id);
        if ($current === null) {
            throw new HttpException(404, 'Dívida não encontrada.');
        }
        if ($current->installments_paid >= $current->total_installments || $current->amount_paid_cents >= $current->total_amount_cents) {
            throw new HttpException(422, 'Esta dívida já está quitada.');
        }

        $installmentValue = (float) $current->total_amount_cents / (int) $current->total_installments;
        $current->installments_paid = (int) $current->installments_paid + 1;
        $current->amount_paid_cents = $current->installments_paid >= (int) $current->total_installments
            ? (int) $current->total_amount_cents
            : min((int) $current->total_amount_cents, (int) round((float) $current->amount_paid_cents + $installmentValue, 2));
        $current->save();

        return $this->present($current->refresh());
    }

    public function delete(int $id): void
    {
        if (! Debt::destroy($id)) {
            throw new HttpException(404, 'Dívida não encontrada.');
        }
    }

    private function validate(array $input): array
    {
        $name = trim((string) ($input['nome'] ?? $input['name'] ?? ''));
        $creditor = trim((string) ($input['credor'] ?? ''));
        $note = trim((string) ($input['observacao'] ?? ''));
        $total = filter_var($input['total_parcelas'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 600]]);
        $paidInstallments = filter_var($input['parcelas_pagas'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 600]]);
        $dueDay = ($input['dia_vencimento'] ?? null) === '' ? null : ($input['dia_vencimento'] ?? null);
        $errors = [];
        if ($name === '' || mb_strlen($name) > 150) {
            $errors['nome'] = 'Informe um nome com até 150 caracteres.';
        }
        if ($creditor !== '' && mb_strlen($creditor) > 150) {
            $errors['credor'] = 'Informe um credor com até 150 caracteres.';
        }
        if (! Validator::positiveNumber($input['valor_total'] ?? null)) {
            $errors['valor_total'] = 'Informe um valor total maior que zero.';
        }
        if ($total === false) {
            $errors['total_parcelas'] = 'Informe entre 1 e 600 parcelas.';
        }
        if ($paidInstallments === false || ($total !== false && $paidInstallments > $total)) {
            $errors['parcelas_pagas'] = 'As parcelas pagas não podem superar o total.';
        }
        if (! Validator::positiveNumber($input['valor_pago'] ?? 0, true) || (float) ($input['valor_pago'] ?? 0) > (float) ($input['valor_total'] ?? 0)) {
            $errors['valor_pago'] = 'O valor pago deve ficar entre zero e o valor total.';
        }
        if ($dueDay !== null && filter_var($dueDay, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 31]]) === false) {
            $errors['dia_vencimento'] = 'Informe um dia entre 1 e 31.';
        }
        Validator::throwIf($errors);

        return [
            'name' => $name,
            'credor' => $creditor === '' ? null : $creditor,
            'total_amount_cents' => (int) round((float) $input['valor_total']),
            'total_installments' => (int) $total,
            'installments_paid' => (int) $paidInstallments,
            'amount_paid_cents' => (int) round((float) ($input['valor_pago'] ?? 0)),
            'due_day' => $dueDay === null ? null : (int) $dueDay,
            'observacao' => $note === '' ? null : $note,
        ];
    }

    private function present(Debt $d): array
    {
        $total = (float) $d->total_amount_cents;
        $paid = (float) $d->amount_paid_cents;
        $saldoDevedor = max(0, $total - $paid);
        $valorParcela = $total / max(1, (int) $d->total_installments);
        $percentualPago = $total > 0 ? min(100, $paid / $total * 100) : 0;
        $quitada = $saldoDevedor <= 0 || (int) $d->installments_paid >= (int) $d->total_installments;
        return array_merge($d->toArray(), [
            'saldo_devedor' => (int) $saldoDevedor,
            'valor_parcela' => (int) round($valorParcela),
            'percentual_pago' => (float) round($percentualPago, 1),
            'situacao' => $quitada ? 'quitada' : 'aberta',
        ]);
    }
}
