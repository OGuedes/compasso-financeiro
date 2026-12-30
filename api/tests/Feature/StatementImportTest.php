<?php

use App\Models\Income;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/* Importação manual de extrato (D24): OFX e CSV, prévia, confirmação e sem duplicar. */

const SAMPLE_OFX = <<<'OFX'
OFXHEADER:100
DATA:OFXSGML
<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>
<STMTTRN><TRNTYPE>DEBIT<DTPOSTED>20261005120000[-3:BRT]<TRNAMT>-42.90<FITID>A1<MEMO>MERCADO BOM PRECO
<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20261005<TRNAMT>5000.00<FITID>A2<MEMO>SALARIO EMPRESA X
<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20261020<TRNAMT>150.00<FITID>A3<MEMO>SALARIO EMPRESA X
</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>
OFX;

function importActor(string $email = 'i@example.com'): array
{
    $user = User::factory()->create(['email' => $email]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '52998224725', 'is_active' => true]);

    return [$profile, ['Authorization' => 'Bearer ' . fullToken($user), 'X-Active-Profile' => $profile->id]];
}

function previewFile($test, array $headers, string $name, string $contents)
{
    return $test->withHeaders($headers)->post('/api/v1/imports/preview', ['file' => UploadedFile::fake()->createWithContent($name, $contents)], ['Accept' => 'application/json']);
}

it('lê OFX: saída vira compra e entrada vira renda na prévia, sem gravar nada', function () {
    [, $h] = importActor();
    $res = previewFile($this, $h, 'extrato.ofx', SAMPLE_OFX)->assertOk();

    expect($res->json('summary.total'))->toBe(3)
        ->and($res->json('rows.0'))->toMatchArray(['date' => '2026-10-05', 'amount_cents' => -4290, 'kind' => 'purchase', 'duplicate' => false, 'external_id' => 'ofx:A1'])
        ->and($res->json('summary.in_cents'))->toBe(515000)
        ->and(Purchase::withoutGlobalScopes()->count())->toBe(0);
});

it('lê CSV brasileiro (ponto e vírgula, 1.234,56, dd/mm/aaaa) e pula linhas de saldo', function () {
    [, $h] = importActor();
    $csv = "Data;Histórico;Valor\n01/10/2026;Saldo anterior;\n03/10/2026;Farmácia Vida;-1.234,56\n04/10/2026;PIX recebido;300,00\n";
    $res = previewFile($this, $h, 'extrato.csv', $csv)->assertOk();

    expect($res->json('rows'))->toHaveCount(2)
        ->and($res->json('rows.0.amount_cents'))->toBe(-123456)
        ->and($res->json('rows.0.description'))->toBe('Farmácia Vida');
});

it('CSV sem colunas reconhecíveis e arquivo inválido dão 422 com mensagem', function () {
    [, $h] = importActor();
    previewFile($this, $h, 'x.csv', "foo;bar\n1;2\n")->assertStatus(422)->assertJsonPath('error.message', 'Não reconhecemos as colunas deste CSV.');
    previewFile($this, $h, 'x.pdf', '%PDF-1.4')->assertStatus(422);
});

it('confirma a importação, grava compra e renda e não duplica ao reimportar', function () {
    [, $h] = importActor();
    $rows = previewFile($this, $h, 'extrato.ofx', SAMPLE_OFX)->json('rows');
    $rows[2]['kind'] = 'skip'; // ignora o segundo crédito

    $this->withHeaders($h)->postJson('/api/v1/imports', ['rows' => $rows])->assertCreated()
        ->assertJson(['purchases' => 1, 'incomes' => 1, 'skipped' => 1, 'duplicates' => 0]);

    expect(Purchase::withoutGlobalScopes()->first())->name->toBe('MERCADO BOM PRECO')->amount_cents->toBe(4290)
        ->and(Income::withoutGlobalScopes()->first())->amount_cents->toBe(500000)->month_reference->toBe('2026-10');

    // Mesmo arquivo de novo: tudo aparece como duplicado e nada é gravado.
    $again = previewFile($this, $h, 'extrato.ofx', SAMPLE_OFX)->json();
    expect($again['summary']['duplicates'])->toBe(3);
    $this->withHeaders($h)->postJson('/api/v1/imports', ['rows' => $again['rows']])->assertJson(['duplicates' => 3, 'purchases' => 0]);
    expect(Purchase::withoutGlobalScopes()->count())->toBe(1);
});

it('dois créditos com a mesma descrição no mês não se sobrescrevem', function () {
    [, $h] = importActor();
    $rows = previewFile($this, $h, 'extrato.ofx', SAMPLE_OFX)->json('rows');
    $this->withHeaders($h)->postJson('/api/v1/imports', ['rows' => $rows])->assertCreated();

    expect(Income::withoutGlobalScopes()->pluck('amount_cents')->sort()->values()->all())->toBe([15000, 500000]);
});

it('isolamento: categoria de outro perfil é recusada e duplicados são por perfil', function () {
    [, $a] = importActor('a@example.com');
    $catA = $this->withHeaders($a)->postJson('/api/v1/categories', ['nome' => 'Mercado'])->json('id');
    app('auth')->forgetGuards();
    [, $b] = importActor('b@example.com');

    $rows = previewFile($this, $b, 'extrato.ofx', SAMPLE_OFX)->json('rows');
    $rows[0]['categoria_id'] = $catA;
    app('auth')->forgetGuards();
    $this->withHeaders($b)->postJson('/api/v1/imports', ['rows' => $rows])->assertStatus(422);
    expect(Purchase::withoutGlobalScopes()->count())->toBe(0); // tudo ou nada

    // A importa o mesmo arquivo: não conta como duplicado de B.
    app('auth')->forgetGuards();
    expect(previewFile($this, $a, 'extrato.ofx', SAMPLE_OFX)->json('summary.duplicates'))->toBe(0);
});
