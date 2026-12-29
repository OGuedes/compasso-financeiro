<?php

namespace App\Services;

use App\Core\Validator;
use App\Models\Debt;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Purchase;
use App\Models\SavingsGoal;

final class SummaryService
{
    public function get(string $month): array
    {
        Validator::requireMonth($month);
        $start = $month . '-01';
        $end = (new \DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');

        $salary = (int) Income::byMonth($month)->sum('amount_cents');
        $expenses = Expense::byMonth($month)->get();
        $fixed = (int) $expenses->sum('amount_cents');
        $paid = (int) $expenses->where('paid', true)->sum('amount_cents');
        $payable = (int) $expenses->where('paid', false)->sum('amount_cents');
        $purchases = (int) Purchase::where('date', '>=', $start)->where('date', '<', $end)->sum('amount_cents');

        $goalRow = SavingsGoal::byMonth($month)->first();
        $percentage = $goalRow ? (float) $goalRow->percentage : 20.0;
        $goal = (int) round($salary * $percentage / 100);
        $balance = $salary - $fixed - $purchases - $goal;

        $categories = [];
        foreach ($expenses as $e) {
            $key = $e->category?->name ?? 'Sem categoria';
            $categories[$key] = ($categories[$key] ?? 0) + $e->amount_cents;
        }
        $purchasesRows = Purchase::where('date', '>=', $start)->where('date', '<', $end)->get();
        foreach ($purchasesRows as $p) {
            $key = $p->category?->name ?? 'Sem categoria';
            $categories[$key] = ($categories[$key] ?? 0) + $p->amount_cents;
        }
        arsort($categories);
        $gastosPorCategoria = array_map(fn ($cat, $total) => ['categoria' => $cat, 'total' => $total], array_keys($categories), array_values($categories));

        return [
            'mes_referencia' => $month,
            'salario_total' => $salary,
            'total_gastos_fixos' => $fixed,
            'total_pago' => $paid,
            'total_a_pagar' => $payable,
            'total_compras_eventuais' => $purchases,
            'percentual_meta' => $percentage,
            'valor_meta_economia' => $goal,
            'saldo_disponivel' => $balance,
            'gastos_por_categoria' => $gastosPorCategoria,
            'situacao' => $balance >= 0 ? 'ok' : 'estourado',
        ];
    }
}
