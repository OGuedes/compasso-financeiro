<?php

namespace App\Services\Import;

use App\Core\HttpException;
use App\Models\Category;
use App\Models\ImportedTransaction;
use App\Models\Income;
use App\Models\Purchase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Importação manual de extrato: prévia (nada é gravado) e confirmação.
 * Saída vira compra; entrada vira renda; o usuário pode ignorar qualquer linha.
 */
class StatementImportService
{
    public function __construct(private StatementParser $parser) {}

    public function preview(UploadedFile $file): array
    {
        $rows = $this->parser->parse((string) file_get_contents($file->getRealPath()), $file->getClientOriginalName());
        $known = ImportedTransaction::whereIn('external_id', array_column($rows, 'external_id'))->pluck('external_id')->flip();

        $rows = array_map(fn ($r) => $r + [
            'kind' => $r['amount_cents'] < 0 ? 'purchase' : 'income',
            'duplicate' => isset($known[$r['external_id']]),
        ], $rows);
        usort($rows, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return [
            'rows' => $rows,
            'summary' => [
                'total' => count($rows),
                'duplicates' => count(array_filter($rows, fn ($r) => $r['duplicate'])),
                'out_cents' => array_sum(array_map(fn ($r) => min(0, $r['amount_cents']), $rows)),
                'in_cents' => array_sum(array_map(fn ($r) => max(0, $r['amount_cents']), $rows)),
            ],
        ];
    }

    /** @param array<int, array> $rows linhas da prévia com kind e categoria_id escolhidos */
    public function commit(array $rows): array
    {
        $profileId = app('current_profile_id');
        $categoryIds = Category::pluck('id')->flip(); // só categorias do perfil ativo
        $result = ['purchases' => 0, 'incomes' => 0, 'skipped' => 0, 'duplicates' => 0];

        DB::transaction(function () use ($rows, $profileId, $categoryIds, &$result) {
            foreach ($rows as $row) {
                if (ImportedTransaction::where('external_id', $row['external_id'])->exists()) {
                    $result['duplicates']++;
                    continue;
                }
                $amount = abs((int) $row['amount_cents']);
                $targetId = null;

                if ($row['kind'] === 'purchase' && $amount > 0) {
                    $category = $row['categoria_id'] ?? null;
                    if ($category !== null && ! isset($categoryIds[$category])) {
                        throw new HttpException(422, 'Categoria não encontrada.', ['categoria_id' => ['Categoria não encontrada.']]);
                    }
                    $targetId = Purchase::create([
                        'profile_id' => $profileId, 'name' => $row['description'], 'amount_cents' => $amount,
                        'date' => $row['date'], 'category_id' => $category, 'observation' => 'Importado do extrato',
                    ])->id;
                    $result['purchases']++;
                } elseif ($row['kind'] === 'income' && $amount > 0) {
                    $month = substr($row['date'], 0, 7);
                    $description = $row['description'];
                    // Renda é única por descrição e mês: créditos repetidos ganham a data para não sobrescrever.
                    if (Income::where('month_reference', $month)->where('description', $description)->exists()) {
                        $description = mb_substr($description, 0, 140) . ' (' . date('d/m', strtotime($row['date'])) . ')';
                    }
                    $n = 2;
                    $base = $description;
                    while (Income::where('month_reference', $month)->where('description', $description)->exists()) {
                        $description = mb_substr($base, 0, 144) . " #{$n}";
                        $n++;
                    }
                    $targetId = Income::create([
                        'profile_id' => $profileId, 'description' => $description, 'amount_cents' => $amount, 'month_reference' => $month,
                    ])->id;
                    $result['incomes']++;
                } else {
                    $result['skipped']++;
                }

                // Ignorados também ficam marcados, para não voltarem na próxima importação.
                ImportedTransaction::create(['external_id' => $row['external_id'], 'target_type' => $targetId ? $row['kind'] : 'skip', 'target_id' => $targetId]);
            }
        });

        return $result;
    }
}
