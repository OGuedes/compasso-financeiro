<?php

use App\Models\Attachment;
use App\Models\IrAsset;
use App\Models\IrDeductible;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

function irActor(string $email = 'ana@example.com'): array
{
    $user = User::factory()->create(['email' => $email]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);

    return [$profile, ['Authorization' => 'Bearer ' . fullToken($user), 'X-Active-Profile' => $profile->id]];
}

function irUpload($test, array $headers): int
{
    app('auth')->forgetGuards();
    $pdf = UploadedFile::fake()->createWithContent('nota.pdf', "%PDF-1.4\n%%EOF");

    return $test->withHeaders($headers)->post('/api/v1/attachments', ['file' => $pdf], ['Accept' => 'application/json'])
        ->assertCreated()->json('attachment.id');
}

it('cadastra o carro (CA-1.7-1) com comprovante e guarda valor e CPF criptografados', function () {
    [$profile, $headers] = irActor();
    $attachmentId = irUpload($this, $headers);

    $asset = $this->withHeaders($headers)->postJson('/api/v1/ir/assets', [
        'group' => '02', 'code' => '01', 'description' => 'Meu carro',
        'acquisition_date' => '2025-03-10', 'acquisition_amount_cents' => 5000000,
        'situation_dec_31' => ['2025' => 5000000], 'owner_cpf_cnpj' => '529.982.247-25',
        'attachment_id' => $attachmentId,
    ])->assertCreated()
        ->assertJsonPath('acquisition_amount_cents', 5000000)
        ->assertJsonPath('owner_cpf_cnpj', '52998224725')
        ->assertJsonPath('situation_dec_31.2025', 5000000)
        ->assertJsonPath('attachments.0.id', $attachmentId)
        ->json();

    $row = DB::table('ir_assets')->find($asset['id']);
    expect($row->acquisition_amount_cents)->not->toContain('5000000')
        ->and($row->owner_cpf_cnpj)->not->toContain('52998224725')
        ->and($row->situation_dec_31)->not->toContain('5000000')
        ->and($row->profile_id)->toBe($profile->id);

    $this->withHeaders($headers)->getJson('/api/v1/ir/assets')->assertOk()->assertJsonCount(1);
});

it('cadastra o dedutível de educação (CA-1.7-2) com CPF do recebedor e descrição criptografados', function () {
    [, $headers] = irActor();

    $item = $this->withHeaders($headers)->postJson('/api/v1/ir/deductibles', [
        'type' => 'educacao', 'description' => 'Escola', 'amount_cents' => 300000,
        'year' => 2026, 'recipient_cpf_cnpj' => '11.222.333/0001-81',
    ])->assertCreated()->assertJsonPath('recipient_cpf_cnpj', '11222333000181')->json();

    $row = DB::table('ir_deductibles')->find($item['id']);
    expect($row->recipient_cpf_cnpj)->not->toContain('11222333000181')
        ->and($row->description)->not->toContain('Escola')
        ->and($row->amount_cents)->toBe(300000);

    $this->withHeaders($headers)->getJson('/api/v1/ir/deductibles?year=2026')->assertJsonCount(1);
    $this->withHeaders($headers)->getJson('/api/v1/ir/deductibles?year=2025')->assertJsonCount(0);
});

it('recusa valor zero ou negativo, CPF inválido e tipo desconhecido', function () {
    [, $headers] = irActor();

    $this->withHeaders($headers)->postJson('/api/v1/ir/deductibles', ['type' => 'educacao', 'amount_cents' => 0, 'year' => 2026])
        ->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['amount_cents']]]);
    $this->withHeaders($headers)->postJson('/api/v1/ir/deductibles', ['type' => 'viagem', 'amount_cents' => 100, 'year' => 2026, 'recipient_cpf_cnpj' => '123.456.789-00'])
        ->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['type', 'recipient_cpf_cnpj']]]);
    $this->withHeaders($headers)->postJson('/api/v1/ir/assets', ['group' => '02', 'code' => '01', 'description' => 'Carro', 'acquisition_amount_cents' => -5])
        ->assertStatus(422);
    $this->withHeaders($headers)->postJson('/api/v1/ir/assets', ['group' => 'ab', 'code' => '1', 'description' => 'Carro'])
        ->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['group', 'code']]]);
});

it('aceita código de bem fora da lista de atalhos (só valida o formato)', function () {
    [, $headers] = irActor();

    $this->withHeaders($headers)->postJson('/api/v1/ir/assets', ['group' => '99', 'code' => '99', 'description' => 'Outro bem'])
        ->assertCreated();
});

it('isolamento (CA-1.7-3): outro perfil não lista, não vê, não edita e não apaga', function () {
    [, $ana] = irActor('ana@example.com');
    [, $bia] = irActor('bia@example.com');

    $asset = $this->withHeaders($ana)->postJson('/api/v1/ir/assets', ['group' => '02', 'code' => '01', 'description' => 'Carro da Ana'])->json('id');
    $ded = $this->withHeaders($ana)->postJson('/api/v1/ir/deductibles', ['type' => 'saude', 'amount_cents' => 1000, 'year' => 2026])->json('id');

    app('auth')->forgetGuards();
    $this->withHeaders($bia)->getJson('/api/v1/ir/assets')->assertJsonCount(0);
    $this->withHeaders($bia)->getJson('/api/v1/ir/deductibles')->assertJsonCount(0);
    $this->withHeaders($bia)->getJson("/api/v1/ir/assets/{$asset}")->assertNotFound();
    $this->withHeaders($bia)->putJson("/api/v1/ir/assets/{$asset}", ['description' => 'invadido'])->assertNotFound();
    $this->withHeaders($bia)->deleteJson("/api/v1/ir/deductibles/{$ded}")->assertNotFound();

    expect(IrAsset::withoutGlobalScopes()->find($asset)->description)->toBe('Carro da Ana')
        ->and(IrDeductible::withoutGlobalScopes()->find($ded))->not->toBeNull();
});

it('não deixa vincular comprovante de outro perfil nem um já usado em outro item', function () {
    [, $ana] = irActor('ana@example.com');
    [, $bia] = irActor('bia@example.com');
    $anaFile = irUpload($this, $ana);

    app('auth')->forgetGuards();
    $this->withHeaders($bia)->postJson('/api/v1/ir/assets', ['group' => '02', 'code' => '01', 'description' => 'Carro', 'attachment_id' => $anaFile])
        ->assertStatus(422);

    app('auth')->forgetGuards();
    $this->withHeaders($ana)->postJson('/api/v1/ir/assets', ['group' => '02', 'code' => '01', 'description' => 'Carro 1', 'attachment_id' => $anaFile])->assertCreated();
    $this->withHeaders($ana)->postJson('/api/v1/ir/deductibles', ['type' => 'saude', 'amount_cents' => 1000, 'year' => 2026, 'attachment_id' => $anaFile])
        ->assertStatus(422);
    expect(IrDeductible::withoutGlobalScopes()->count())->toBe(0); // transação desfeita
});

it('excluir o bem apaga o comprovante e o arquivo', function () {
    [, $headers] = irActor();
    $attachmentId = irUpload($this, $headers);
    $path = Attachment::withoutGlobalScopes()->find($attachmentId)->file_path;

    $asset = $this->withHeaders($headers)->postJson('/api/v1/ir/assets', ['group' => '02', 'code' => '01', 'description' => 'Carro', 'attachment_id' => $attachmentId])->json('id');
    $this->withHeaders($headers)->deleteJson("/api/v1/ir/assets/{$asset}")->assertNoContent();

    expect(Attachment::withoutGlobalScopes()->find($attachmentId))->toBeNull();
    Storage::disk('local')->assertMissing($path);
});

it('edita só os campos enviados', function () {
    [, $headers] = irActor();
    $id = $this->withHeaders($headers)->postJson('/api/v1/ir/deductibles', ['type' => 'saude', 'description' => 'Dentista', 'amount_cents' => 1000, 'year' => 2026])->json('id');

    $this->withHeaders($headers)->putJson("/api/v1/ir/deductibles/{$id}", ['amount_cents' => 2500])
        ->assertOk()->assertJsonPath('amount_cents', 2500)->assertJsonPath('description', 'Dentista');
});
