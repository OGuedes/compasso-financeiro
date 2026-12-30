<?php

namespace App\Services\Import;

use App\Core\HttpException;

/**
 * Lê extratos exportados pelo internet banking (OFX ou CSV) e devolve lançamentos
 * normalizados: date (Y-m-d), description, amount_cents (negativo = saída), external_id.
 */
class StatementParser
{
    public const MAX_ROWS = 2000;

    /** @return array<int, array{date: string, description: string, amount_cents: int, external_id: string}> */
    public function parse(string $contents, string $filename): array
    {
        $contents = $this->toUtf8($contents);
        $isOfx = str_ends_with(strtolower($filename), '.ofx') || stripos($contents, '<OFX>') !== false || stripos($contents, 'OFXHEADER') !== false;
        $rows = $isOfx ? $this->parseOfx($contents) : $this->parseCsv($contents);

        if ($rows === []) {
            throw new HttpException(422, 'Não encontramos lançamentos neste arquivo.', ['file' => ['Confira se é o extrato em OFX ou CSV exportado pelo banco.']]);
        }
        if (count($rows) > self::MAX_ROWS) {
            throw new HttpException(422, 'Arquivo com lançamentos demais.', ['file' => ['Importe no máximo ' . self::MAX_ROWS . ' lançamentos por vez (ex.: um mês).']]);
        }

        return $rows;
    }

    private function toUtf8(string $s): string
    {
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s); // BOM

        return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
    }

    private function parseOfx(string $s): array
    {
        preg_match_all('/<STMTTRN>(.*?)(?:<\/STMTTRN>|(?=<STMTTRN>)|(?=<\/BANKTRANLIST>))/is', $s, $blocks);
        $rows = [];
        foreach ($blocks[1] as $block) {
            $tag = fn (string $name) => preg_match('/<' . $name . '>([^<\r\n]*)/i', $block, $m) ? trim($m[1]) : null;
            $amount = $tag('TRNAMT');
            $date = $tag('DTPOSTED');
            if ($amount === null || $date === null || ! preg_match('/^(\d{4})(\d{2})(\d{2})/', $date, $d)) {
                continue;
            }
            $cents = $this->toCents($amount);
            $description = $tag('MEMO') ?: ($tag('NAME') ?: 'Lançamento');
            $ymd = "{$d[1]}-{$d[2]}-{$d[3]}";
            $rows[] = [
                'date' => $ymd,
                'description' => $this->clean($description),
                'amount_cents' => $cents,
                'external_id' => 'ofx:' . ($tag('FITID') ?: hash('sha256', "{$ymd}|{$cents}|{$description}")),
            ];
        }

        return $rows;
    }

    private function parseCsv(string $s): array
    {
        $lines = array_values(array_filter(preg_split('/\r\n|\r|\n/', $s), fn ($l) => trim($l) !== ''));
        if (count($lines) < 2) {
            return [];
        }
        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($h) => $this->normalize($h), str_getcsv($lines[0], $delimiter));

        $find = function (array $names) use ($header) {
            foreach ($header as $i => $h) {
                foreach ($names as $n) {
                    if ($h === $n || str_contains($h, $n)) {
                        return $i;
                    }
                }
            }

            return null;
        };
        $dateCol = $find(['data', 'date']);
        $descCol = $find(['descricao', 'historico', 'lancamento', 'description', 'memo', 'titulo', 'estabelecimento']);
        $valueCol = $find(['valor', 'amount', 'value', 'quantia']);
        if ($dateCol === null || $valueCol === null) {
            throw new HttpException(422, 'Não reconhecemos as colunas deste CSV.', ['file' => ['O arquivo precisa ter colunas de data e valor (ex.: "Data;Descrição;Valor").']]);
        }

        $rows = [];
        $seen = [];
        foreach (array_slice($lines, 1) as $line) {
            $cols = str_getcsv($line, $delimiter);
            $date = $this->parseDate($cols[$dateCol] ?? '');
            $raw = trim($cols[$valueCol] ?? '');
            if (! $date || $raw === '' || ! preg_match('/\d/', $raw)) {
                continue; // linhas de saldo, totais ou rodapé
            }
            $cents = $this->toCents($raw);
            $description = $this->clean($descCol !== null ? ($cols[$descCol] ?? '') : '') ?: 'Lançamento';
            // CSV não tem ID do banco: a impressão digital da linha evita duplicar ao reimportar.
            $key = hash('sha256', "{$date}|{$cents}|" . mb_strtolower($description));
            $seen[$key] = ($seen[$key] ?? 0) + 1;
            $rows[] = ['date' => $date, 'description' => $description, 'amount_cents' => $cents, 'external_id' => "csv:{$key}:{$seen[$key]}"];
        }

        return $rows;
    }

    /** "1.234,56", "-1234.56", "R$ -10,00", "(10,00)" → centavos. */
    private function toCents(string $raw): int
    {
        $raw = trim($raw);
        $negative = str_contains($raw, '-') || (str_starts_with($raw, '(') && str_ends_with($raw, ')')) || preg_match('/\bD$/i', $raw);
        $digits = preg_replace('/[^\d,.]/', '', $raw);
        $lastComma = strrpos($digits, ',');
        $lastDot = strrpos($digits, '.');
        if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot)) {
            $digits = str_replace(['.', ','], ['', '.'], $digits); // formato brasileiro
        } else {
            $digits = str_replace(',', '', $digits);
        }
        $cents = (int) round(((float) $digits) * 100);

        return $negative ? -$cents : $cents;
    }

    private function parseDate(string $raw): ?string
    {
        $raw = trim($raw);
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $raw, $m)) {
            return checkdate((int) $m[2], (int) $m[1], (int) $m[3]) ? "{$m[3]}-{$m[2]}-{$m[1]}" : null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $m)) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? "{$m[1]}-{$m[2]}-{$m[3]}" : null;
        }

        return null;
    }

    private function normalize(string $h): string
    {
        $h = mb_strtolower(trim($h, " \"'\t"));

        return strtr($h, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ú' => 'u', 'ç' => 'c']);
    }

    private function clean(string $s): string
    {
        return mb_substr(trim(preg_replace('/\s+/', ' ', $s)), 0, 150);
    }
}
