<?php

use App\Models\AdminAuditLog;
use App\Models\FiscalConfig;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;

beforeEach(function () {
    config([
        'admin.emails' => ['dono@example.com'],
        'admin.github_users' => ['dono-gh'],
        'services.github.client_id' => 'id', 'services.github.client_secret' => 'secret',
        'services.google.client_id' => 'id', 'services.google.client_secret' => 'secret',
    ]);
});

function fakeProvider(string $provider, array $data): void
{
    $user = (new SocialUser)->setRaw($data['raw'] ?? [])->map([
        'id' => $data['id'], 'nickname' => $data['nickname'] ?? null, 'name' => $data['name'] ?? 'Dono', 'email' => $data['email'] ?? null,
    ]);
    $driver = Mockery::mock();
    $driver->shouldReceive('stateless')->andReturnSelf();
    $driver->shouldReceive('user')->andReturn($user);
    Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
}

function oauthCallback($test, string $provider): string
{
    Cache::put('admin_oauth_state:st', $provider, 600);
    $location = $test->get("/api/v1/admin/auth/{$provider}/callback?state=st&code=x")->assertRedirect()->headers->get('Location');

    return $location;
}

it('github autorizado recebe ticket, troca por token provisório e precisa do 2FA', function () {
    fakeProvider('github', ['id' => '77', 'nickname' => 'Dono-GH', 'email' => 'dono@example.com']);
    $location = oauthCallback($this, 'github');
    expect($location)->toContain('#/admin?ticket=');
    $ticket = explode('ticket=', $location)[1];

    $r = $this->postJson('/api/v1/admin/auth/exchange', ['ticket' => $ticket])->assertOk()->assertJsonPath('requires_2fa', true);
    $this->postJson('/api/v1/admin/auth/exchange', ['ticket' => $ticket])->assertStatus(401); // uso único

    $this->withToken($r->json('token'))->getJson('/api/v1/admin/overview')->assertStatus(403);
    $user = User::where('email', 'dono@example.com')->first();
    expect($user->is_admin)->toBeTrue()->and(SocialAccount::where('provider', 'github')->where('provider_id', '77')->exists())->toBeTrue();
});

it('github fora da lista é negado e fica registrado', function () {
    fakeProvider('github', ['id' => '9', 'nickname' => 'intruso']);
    expect(oauthCallback($this, 'github'))->toContain('erro=nao-autorizado');
    expect(User::count())->toBe(0)->and(AdminAuditLog::where('action', 'auth.denied')->exists())->toBeTrue();
});

it('google exige e-mail verificado da lista', function () {
    fakeProvider('google', ['id' => 'g1', 'email' => 'dono@example.com', 'raw' => ['email_verified' => false]]);
    expect(oauthCallback($this, 'google'))->toContain('erro=nao-autorizado');
});

it('state inválido é recusado', function () {
    $this->get('/api/v1/admin/auth/github/callback?state=errado&code=x')->assertRedirect();
    expect(User::count())->toBe(0);
});

it('conta comum com o mesmo e-mail continua separada', function () {
    $comum = User::factory()->create(['email' => 'dono@example.com']);
    fakeProvider('google', ['id' => 'g1', 'email' => 'dono@example.com', 'raw' => ['email_verified' => true]]);
    oauthCallback($this, 'google');

    expect($comum->fresh()->is_admin)->toBeFalse();
    expect(User::where('is_admin', true)->first()->email)->toBe('dono@example.com@google.admin.local');
});

it('master não entra por senha e não ganha aparelho confiável', function () {
    $master = User::factory()->create(['email' => 'm@x.com', 'password' => 'senha-forte-123']);
    $master->forceFill(['is_admin' => true])->save();
    $this->postJson('/api/v1/login', ['email' => 'm@x.com', 'password' => 'senha-forte-123'])->assertStatus(403);
});

it('usuário comum não acessa o painel e master lista usuários sem valores na listagem', function () {
    $comum = User::factory()->create();
    $this->withToken(fullToken($comum))->getJson('/api/v1/admin/overview')->assertStatus(403);

    $master = User::factory()->create();
    $master->forceFill(['is_admin' => true])->save();
    $token = fullToken($master);
    $this->app['auth']->forgetGuards();

    $r = $this->withToken($token)->getJson('/api/v1/admin/users')->assertOk();
    expect($r->json('meta.total'))->toBe(1)
        ->and(array_keys($r->json('data.0')))->toEqual(['id', 'name', 'email', 'email_verified', 'two_factor_enabled', 'profiles_pf', 'profiles_pj', 'blocked', 'created_at']);
    expect(AdminAuditLog::where('action', 'users.list')->exists())->toBeTrue();
});

it('master edita e confirma valores fiscais com registro', function () {
    $master = User::factory()->create();
    $master->forceFill(['is_admin' => true])->save();
    $h = ['Authorization' => 'Bearer ' . fullToken($master)];
    $values = ['minimum_wage_cents' => 170000, 'mei_inss_percent' => 5, 'mei_icms_cents' => 100, 'mei_iss_cents' => 500,
        'mei_annual_limit_cents' => 8100000, 'limit_alert_percent' => 80, 'das_due_day' => 20];

    $this->withHeaders($h)->putJson('/api/v1/admin/fiscal/2027', $values)->assertOk()->assertJsonPath('confirmed_at', null);
    $this->withHeaders($h)->postJson('/api/v1/admin/fiscal/2027/confirm')->assertOk();
    expect(FiscalConfig::firstWhere('year', 2027)->confirmed_at)->not->toBeNull();
    expect(AdminAuditLog::pluck('action')->all())->toContain('fiscal.create', 'fiscal.confirm');
});

function makeMaster(): User
{
    $master = User::factory()->create(['email' => 'master@example.com']);
    $master->forceFill(['is_admin' => true])->save();

    return $master;
}

it('sessão do master expira em 8 horas e pede o 2FA de novo', function () {
    $token = fullToken(makeMaster());
    $this->withToken($token)->getJson('/api/v1/admin/overview')->assertOk();

    $this->app['auth']->forgetGuards();
    $this->travel(8)->hours();
    $this->travel(1)->minutes();
    $this->withToken($token)->getJson('/api/v1/admin/overview')->assertStatus(401);
});

it('master entra com código de recuperação, que só vale uma vez', function () {
    $master = makeMaster();
    $master->forceFill([
        'two_factor_enabled' => true,
        'two_factor_secret' => app('pragmarx.google2fa')->generateSecretKey(),
        'recovery_codes' => json_encode([\Illuminate\Support\Facades\Hash::make('ABCD-EFGH')]),
    ])->save();

    $pending = \App\Support\TwoFactorTokens::issuePending($master);
    $r = $this->withToken($pending)->postJson('/api/v1/2fa/recovery', ['recovery_code' => 'ABCD-EFGH'])->assertOk()->assertJsonPath('is_admin', true);
    $this->app['auth']->forgetGuards();
    $this->withToken($r->json('token'))->getJson('/api/v1/admin/overview')->assertOk();

    $this->app['auth']->forgetGuards();
    $again = \App\Support\TwoFactorTokens::issuePending($master->fresh());
    $this->withToken($again)->postJson('/api/v1/2fa/recovery', ['recovery_code' => 'ABCD-EFGH'])->assertStatus(401);
});

it('admin:reset-2fa zera o 2FA, derruba as sessões e registra', function () {
    $master = makeMaster();
    $token = fullToken($master);

    $this->artisan('admin:reset-2fa', ['email' => 'master@example.com', '--force' => true])->assertSuccessful();

    $master->refresh();
    expect($master->two_factor_enabled)->toBeFalse()->and($master->two_factor_secret)->toBeNull()->and($master->tokens()->count())->toBe(0);
    expect(AdminAuditLog::where('action', 'cli.reset_2fa')->exists())->toBeTrue();
    $this->withToken($token)->getJson('/api/v1/admin/overview')->assertStatus(401);
});

it('admin:reset-2fa recusa e-mail que não é de master', function () {
    makeMaster();
    User::factory()->create(['email' => 'comum@example.com']);
    $this->artisan('admin:reset-2fa', ['email' => 'comum@example.com', '--force' => true])->assertFailed();
    expect(User::firstWhere('email', 'comum@example.com')->is_admin)->toBeFalse();
});

function masterHeaders(): array
{
    return ['Authorization' => 'Bearer ' . fullToken(makeMaster())];
}

function userWithExpense(): array
{
    $user = User::factory()->create(['email' => 'cliente@example.com']);
    $profile = \App\Models\Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '529.982.247-25']);
    app()->instance('current_profile_id', $profile->id);
    \App\Models\Expense::create(['name' => 'Aluguel', 'amount_cents' => 150000, 'month_reference' => '2026-12', 'due_day' => 5, 'paid' => false]);
    app()->forgetInstance('current_profile_id');

    return [$user, $profile];
}

it('master vê lançamentos de um usuário só com motivo, e o acesso fica registrado', function () {
    [$user, $profile] = userWithExpense();
    $h = masterHeaders();

    $this->withHeaders($h)->getJson("/api/v1/admin/users/{$user->id}")->assertOk()->assertJsonPath('profiles.0.name', 'Pessoal');
    $this->withHeaders($h)->postJson("/api/v1/admin/users/{$user->id}/profiles/{$profile->id}/view", ['mes' => '2026-12'])->assertStatus(422);

    $r = $this->withHeaders($h)->postJson("/api/v1/admin/users/{$user->id}/profiles/{$profile->id}/view", ['mes' => '2026-12', 'reason' => 'Usuário pediu ajuda no suporte'])->assertOk();
    expect($r->json('expenses.0.nome'))->toBe('Aluguel')->and($r->json('read_only'))->toBeTrue();
    $log = AdminAuditLog::where('action', 'user.view_data')->first();
    expect($log->meta['reason'])->toBe('Usuário pediu ajuda no suporte')->and($log->meta['profile_id'])->toBe($profile->id);
});

it('perfil de outro usuário não abre pela rota de um usuário', function () {
    [, $profile] = userWithExpense();
    $outro = User::factory()->create();
    $this->withHeaders(masterHeaders())->postJson("/api/v1/admin/users/{$outro->id}/profiles/{$profile->id}/view", ['mes' => '2026-12', 'reason' => 'Teste de isolamento'])->assertStatus(404);
});

it('bloquear derruba as sessões, impede o login e desbloquear devolve o acesso', function () {
    $user = User::factory()->create(['email' => 'b@example.com', 'password' => 'senha-forte-123']);
    $userToken = fullToken($user);
    $h = masterHeaders();

    $this->withHeaders($h)->postJson("/api/v1/admin/users/{$user->id}/block")->assertOk();
    expect($user->tokens()->count())->toBe(0);
    $this->app['auth']->forgetGuards();
    $this->withToken($userToken)->getJson('/api/v1/profiles')->assertStatus(401);
    $this->postJson('/api/v1/login', ['email' => 'b@example.com', 'password' => 'senha-forte-123'])->assertStatus(403);

    $this->withHeaders($h)->postJson("/api/v1/admin/users/{$user->id}/unblock")->assertOk();
    $this->postJson('/api/v1/login', ['email' => 'b@example.com', 'password' => 'senha-forte-123'])->assertOk();
    expect(AdminAuditLog::pluck('action')->all())->toContain('user.block', 'user.unblock');
});

it('master zera o 2FA de um usuário e não mexe em outro master', function () {
    $user = User::factory()->create();
    fullToken($user);
    $h = masterHeaders();

    $this->withHeaders($h)->postJson("/api/v1/admin/users/{$user->id}/reset-2fa")->assertOk();
    expect($user->fresh()->two_factor_enabled)->toBeFalse()->and($user->tokens()->count())->toBe(0);

    $outroMaster = User::factory()->create();
    $outroMaster->forceFill(['is_admin' => true])->save();
    $this->withHeaders($h)->postJson("/api/v1/admin/users/{$outroMaster->id}/block")->assertStatus(403);
});

it('master usa o app normal com os próprios perfis', function () {
    $h = masterHeaders();
    $this->withHeaders($h)->postJson('/api/v1/profiles', ['type' => 'pf', 'name' => 'Minhas finanças', 'cpf' => '529.982.247-25'])->assertSuccessful();
    $this->withHeaders($h)->getJson('/api/v1/profiles')->assertOk()->assertJsonFragment(['name' => 'Minhas finanças']);
});

it('registro de ações é paginado e filtra por tipo', function () {
    $h = masterHeaders();
    $this->withHeaders($h)->getJson('/api/v1/admin/users')->assertOk();
    $this->withHeaders($h)->getJson('/api/v1/admin/audit?action=users')->assertOk()->assertJsonPath('data.0.action', 'users.list')->assertJsonPath('meta.page', 1);
});
