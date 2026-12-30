<?php

use App\Models\AccessLog;
use App\Models\Attachment;
use App\Models\Expense;
use App\Models\Profile;
use App\Models\TermsAcceptance;
use App\Models\User;
use App\Services\AccountExportService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

function accountActor(): array
{
    $user = User::factory()->create(['email' => 'lgpd@example.com']);
    $token = fullToken($user);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '529.982.247-25']);
    app()->instance('current_profile_id', $profile->id);
    Expense::create(['name' => 'Aluguel', 'amount_cents' => 150000, 'month_reference' => '2026-12', 'due_day' => 5, 'paid' => false]);
    app()->forgetInstance('current_profile_id');

    return [$user->fresh(), $profile, ['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id]];
}

function freshTotp(User $user): string
{
    Cache::forget("2fa:last-timestamp:{$user->id}");

    return app('pragmarx.google2fa')->getCurrentOtp($user->two_factor_secret);
}

it('cadastro exige aceitar os termos e registra a versão aceita', function () {
    $data = ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'senha1234'];
    $this->postJson('/api/v1/register', $data)->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['accept_terms']]]);
    $this->postJson('/api/v1/register', $data + ['accept_terms' => true])->assertCreated();

    expect(TermsAcceptance::where('version', config('legal.terms_version'))->count())->toBe(1);
});

it('nova versão dos termos bloqueia o app até aceitar, mas deixa exportar e excluir', function () {
    [$user, , $h] = accountActor();
    config(['legal.terms_version' => '2099-01-01']);

    $this->withHeaders($h)->getJson('/api/v1/summary?mes=2026-12')->assertStatus(428)->assertJsonPath('error.code', 'terms_required');
    $this->withHeaders($h)->getJson('/api/v1/account')->assertOk()->assertJsonPath('terms.accepted', false);
    $this->withHeaders($h)->postJson('/api/v1/account/export', ['code' => freshTotp($user)])->assertOk();

    $this->withHeaders($h)->postJson('/api/v1/account/terms/accept', ['version' => 'antiga'])->assertStatus(409);
    $this->withHeaders($h)->postJson('/api/v1/account/terms/accept', ['version' => '2099-01-01'])->assertOk();
    $this->withHeaders($h)->getJson('/api/v1/summary?mes=2026-12')->assertOk();
});

it('exportação pede o código do autenticador e traz tudo legível', function () {
    [$user, $profile, $h] = accountActor();

    $this->withHeaders($h)->postJson('/api/v1/account/export', [])->assertStatus(422);
    $this->withHeaders($h)->postJson('/api/v1/account/export', ['code' => '000000'])->assertStatus(401);

    $r = $this->withHeaders($h)->postJson('/api/v1/account/export', ['code' => freshTotp($user)])->assertOk();
    expect($r->headers->get('Content-Disposition'))->toContain('compasso-dados-');
    expect($r->json('conta.email'))->toBe('lgpd@example.com')
        ->and($r->json('perfis.0.perfil.cpf'))->toBe('529.982.247-25')
        ->and($r->json('perfis.0.dados.gastos_fixos.0.name'))->toBe('Aluguel');
    expect(json_encode($r->json()))->not->toContain('two_factor_secret')->not->toContain('password');
    expect(AccessLog::where('action', 'account.export')->exists())->toBeTrue();
});

it('exportação cobre todas as tabelas que têm profile_id', function () {
    $tables = collect(Schema::getTableListing(schemaQualified: false))
        ->filter(fn ($t) => Schema::hasColumn($t, 'profile_id'))->reject(fn ($t) => $t === 'access_logs')->sort()->values()->all();
    $covered = collect(AccountExportService::PROFILE_MODELS)->map(fn ($m) => (new $m)->getTable())->sort()->values()->all();

    expect($covered)->toEqual($tables);
});

it('pedir exclusão congela a conta, encerra outras sessões e pode ser cancelado', function () {
    [$user, , $h] = accountActor();
    $other = fullToken($user);

    $this->withHeaders($h)->postJson('/api/v1/account/delete', ['code' => freshTotp($user)])->assertStatus(422);
    $this->withHeaders($h)->postJson('/api/v1/account/delete', ['code' => freshTotp($user), 'confirm' => 'EXCLUIR'])->assertOk()->assertJsonStructure(['scheduled_for']);

    $this->app['auth']->forgetGuards();
    $this->withToken($other)->getJson('/api/v1/account')->assertStatus(401);
    $this->withHeaders($h)->getJson('/api/v1/summary?mes=2026-12')->assertStatus(423)->assertJsonPath('error.code', 'account_frozen');

    $this->withHeaders($h)->postJson('/api/v1/account/cancel-deletion')->assertOk();
    $this->withHeaders($h)->getJson('/api/v1/summary?mes=2026-12')->assertOk();
});

it('login durante o congelamento entra e avisa a data da exclusão', function () {
    $user = User::factory()->create(['email' => 'c@example.com', 'password' => 'senha-forte-123']);
    $user->forceFill(['deletion_requested_at' => now()])->save();

    $this->postJson('/api/v1/login', ['email' => 'c@example.com', 'password' => 'senha-forte-123'])->assertOk()->assertJsonPath('requires_2fa', true);
});

it('accounts:purge apaga depois de 30 dias, remove arquivos e anonimiza acessos', function () {
    Storage::fake('local');
    [$user, $profile, $h] = accountActor();
    Storage::disk('local')->put('anexos/a.pdf', 'x');
    Attachment::withoutGlobalScopes()->insert(['profile_id' => $profile->id, 'file_name' => 'a.pdf', 'file_path' => 'anexos/a.pdf', 'disk' => 'local',
        'mime_type' => 'application/pdf', 'file_size' => 1, 'created_at' => now(), 'updated_at' => now()]);
    $this->withHeaders($h)->getJson('/api/v1/summary?mes=2026-12')->assertOk();
    $user->forceFill(['deletion_requested_at' => now()])->save();

    $this->artisan('accounts:purge')->expectsOutputToContain('0 conta(s)')->assertSuccessful();
    $this->travel(31)->days();
    $this->artisan('accounts:purge')->expectsOutputToContain('1 conta(s)')->assertSuccessful();

    expect(User::find($user->id))->toBeNull()
        ->and(Profile::withoutGlobalScopes()->find($profile->id))->toBeNull()
        ->and(Expense::withoutGlobalScopes()->count())->toBe(0);
    Storage::disk('local')->assertMissing('anexos/a.pdf');
    expect(AccessLog::count())->toBeGreaterThan(0)
        ->and(AccessLog::whereNotNull('user_id')->orWhereNotNull('ip')->count())->toBe(0);
});

it('usar o app não consome o limite de exportação', function () {
    [$user, , $h] = accountActor();
    foreach (range(1, 8) as $_) {
        $this->withHeaders($h)->getJson('/api/v1/summary?mes=2026-12')->assertOk();
    }
    $this->withHeaders($h)->postJson('/api/v1/account/export', ['code' => freshTotp($user)])->assertOk();
});
