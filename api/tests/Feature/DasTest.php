<?php

use App\Models\DasReturn;
use App\Models\FiscalConfig;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    // Valores de teste, escolhidos para conta fácil (não são os oficiais).
    FiscalConfig::create([
        'year' => 2026, 'minimum_wage_cents' => 150000, 'mei_inss_percent' => '5.00',
        'mei_icms_cents' => 100, 'mei_iss_cents' => 500, 'mei_annual_limit_cents' => 8100000,
        'limit_alert_percent' => 80, 'das_due_day' => 20,
    ]);
});

function dasActor(string $type = 'pj', string $email = 'mei@example.com', ?string $activity = 'services'): array
{
    $user = User::factory()->create(['email' => $email]);
    $profile = Profile::create([
        'user_id' => $user->id, 'type' => $type, 'name' => $type === 'pj' ? 'Minha MEI' : 'Pessoal',
        'cnpj' => $type === 'pj' ? '11.222.333/0001-81' : null, 'cpf' => $type === 'pf' ? '529.982.247-25' : null,
        'mei_activity' => $type === 'pj' ? $activity : null,
    ]);

    return [$profile, ['Authorization' => 'Bearer ' . fullToken($user), 'X-Active-Profile' => $profile->id]];
}

it('registra faturamento de R$ 5.000 em 2026-10 (CA-1.8-1) e estima a DAS fixa do MEI (CA-1.8-2)', function () {
    [, $headers] = dasActor(activity: 'services');

    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 500000])
        ->assertCreated()
        ->assertJsonPath('revenue.revenue_cents', 500000)
        // 5% de 1.500,00 = 75,00 + ISS 5,00 = 80,00
        ->assertJsonPath('das.estimated_das_cents', 8000)
        ->assertJsonPath('das.status', 'pending')
        ->assertJsonPath('das.due_date', '2026-11-20');
});

it('a estimativa não depende do faturamento e soma ICMS/ISS conforme a atividade', function () {
    [, $commerce] = dasActor(email: 'a@example.com', activity: 'commerce');
    [, $both] = dasActor(email: 'b@example.com', activity: 'both');

    $this->withHeaders($commerce)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-03', 'revenue_cents' => 100])->assertJsonPath('das.estimated_das_cents', 7600);
    $this->withHeaders($commerce)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-04', 'revenue_cents' => 900000])->assertJsonPath('das.estimated_das_cents', 7600);
    app('auth')->forgetGuards();
    $this->withHeaders($both)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-03', 'revenue_cents' => 100])->assertJsonPath('das.estimated_das_cents', 8100);
});

it('usa os valores do ano na tabela (muda a config, muda a estimativa)', function () {
    [, $headers] = dasActor();
    FiscalConfig::where('year', 2026)->update(['minimum_wage_cents' => 200000]);

    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-05', 'revenue_cents' => 1000])
        ->assertJsonPath('das.estimated_das_cents', 10500);
});

it('ano sem configuração fiscal usa o ano anterior e avisa que está a confirmar', function () {
    [, $headers] = dasActor();

    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2027-01', 'revenue_cents' => 1000])->assertSuccessful();
    $this->withHeaders($headers)->getJson('/api/v1/pj/das?year=2027')->assertOk()
        ->assertJsonPath('values_to_confirm', true)
        ->assertJsonPath('fiscal.year_used', 2026)
        ->assertJsonPath('limit.annual_limit_cents', 8100000);
});

it('ano confirmado não pede confirmação; ano sem confirmação pede', function () {
    [, $headers] = dasActor();
    FiscalConfig::where('year', 2026)->update(['confirmed_at' => now()]);
    FiscalConfig::create(['year' => 2025, 'minimum_wage_cents' => 140000, 'mei_inss_percent' => '5.00', 'mei_icms_cents' => 100,
        'mei_iss_cents' => 500, 'mei_annual_limit_cents' => 8100000, 'limit_alert_percent' => 80, 'das_due_day' => 20]);

    $this->withHeaders($headers)->getJson('/api/v1/pj/das?year=2026')->assertJsonPath('values_to_confirm', false)->assertJsonPath('fiscal.notice', null);
    $this->withHeaders($headers)->getJson('/api/v1/pj/das?year=2025')->assertJsonPath('values_to_confirm', true)->assertJsonPath('fiscal.confirmed', false);
});

it('fiscal:check avisa em dezembro quando o próximo ano falta', function () {
    FiscalConfig::where('year', 2026)->update(['confirmed_at' => now()]);
    $this->travelTo('2026-12-05 09:00:00');
    $this->artisan('fiscal:check')->expectsOutputToContain('Valores fiscais de 2027 não cadastrados')->assertSuccessful();

    $this->travelTo('2026-06-05 09:00:00');
    $this->artisan('fiscal:check')->expectsOutput('Valores fiscais em dia.')->assertSuccessful();
});

it('mesmo mês atualiza o faturamento (upsert) e recusa valor negativo', function () {
    [, $headers] = dasActor();

    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 500000]);
    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 700000])->assertCreated();
    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-11', 'revenue_cents' => -1])->assertStatus(422);

    $this->withHeaders($headers)->getJson('/api/v1/pj/das?year=2026')
        ->assertJsonCount(1, 'months')
        ->assertJsonPath('months.0.revenue_cents', 700000)
        ->assertJsonPath('limit.accumulated_cents', 700000);
});

it('exige a atividade do MEI antes do primeiro faturamento', function () {
    [, $headers] = dasActor(activity: null);

    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 1000])->assertStatus(422);
    $this->withHeaders($headers)->putJson('/api/v1/pj/activity', ['mei_activity' => 'services'])->assertOk();
    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 1000])->assertCreated();
});

it('marca a DAS como paga com comprovante (CA-1.8-3) e mantém o valor da época', function () {
    [, $headers] = dasActor();
    $id = $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 500000])->json('das.id');
    $file = $this->withHeaders($headers)->post('/api/v1/attachments', ['file' => UploadedFile::fake()->createWithContent('das.pdf', "%PDF-1.4\n%%EOF")], ['Accept' => 'application/json'])->json('attachment.id');

    $this->withHeaders($headers)->patchJson("/api/v1/pj/das/{$id}/pay", ['attachment_id' => $file])
        ->assertOk()->assertJsonPath('status', 'paid')->assertJsonPath('attachments.0.id', $file);
    expect(DasReturn::withoutGlobalScopes()->find($id)->paid_at)->not->toBeNull();

    FiscalConfig::where('year', 2026)->update(['minimum_wage_cents' => 300000]);
    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 600000])
        ->assertJsonPath('das.estimated_das_cents', 8000)->assertJsonPath('das.status', 'paid');
});

it('avisa quando o faturamento do ano chega a 80% do limite (CA-1.8-4)', function () {
    [, $headers] = dasActor();

    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-01', 'revenue_cents' => 6479900]);
    $this->withHeaders($headers)->getJson('/api/v1/pj/das?year=2026')->assertJsonPath('limit.alert', false);

    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-02', 'revenue_cents' => 100]);
    $this->withHeaders($headers)->getJson('/api/v1/pj/das?year=2026')
        ->assertJsonPath('limit.alert', true)
        ->assertJsonPath('limit.used_percent', 80)
        ->assertJsonPath('limit.exceeded', false);
});

it('vencimento em fim de semana passa para segunda', function () {
    [, $headers] = dasActor();

    // 20/06/2026 é sábado → 22/06/2026 (segunda).
    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-05', 'revenue_cents' => 1000])
        ->assertJsonPath('das.due_date', '2026-06-22');
});

it('perfil PF não acessa as rotas de DAS (CA-1.8-5)', function () {
    [, $headers] = dasActor(type: 'pf');

    $this->withHeaders($headers)->getJson('/api/v1/pj/das')->assertForbidden();
    $this->withHeaders($headers)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 1000])->assertForbidden();
});

it('isolamento: outra empresa não vê faturamento nem paga a DAS alheia', function () {
    [, $ana] = dasActor(email: 'ana@example.com');
    [, $bia] = dasActor(email: 'bia@example.com');
    $id = $this->withHeaders($ana)->postJson('/api/v1/pj/revenue', ['month_reference' => '2026-10', 'revenue_cents' => 500000])->json('das.id');

    app('auth')->forgetGuards();
    $this->withHeaders($bia)->getJson('/api/v1/pj/das?year=2026')->assertJsonCount(0, 'months')->assertJsonPath('limit.accumulated_cents', 0);
    $this->withHeaders($bia)->patchJson("/api/v1/pj/das/{$id}/pay")->assertNotFound();
    expect(DasReturn::withoutGlobalScopes()->find($id)->status)->toBe('pending');
});
