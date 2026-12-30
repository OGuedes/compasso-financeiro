<?php

use App\Models\User;
use App\Support\TwoFactorTokens;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('cadastra um usuário com e-mail não verificado', function () {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'Maria da Silva',
        'email' => 'maria@example.com',
        'password' => 'senha1234',
        'accept_terms' => true,
    ]);

    $response->assertStatus(201);
    $response->assertJson([
        'user' => [
            'name' => 'Maria da Silva',
            'email' => 'maria@example.com',
            'email_verified_at' => null,
        ],
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'maria@example.com',
        'email_verified_at' => null,
    ]);

    $user = User::where('email', 'maria@example.com')->first();
    $this->assertTrue(Hash::check('senha1234', $user->password));
    $this->assertNotEquals('senha1234', $user->password);
});

it('não permite cadastro com e-mail duplicado', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);

    $this->postJson('/api/v1/register', [
        'name' => 'Maria',
        'email' => 'maria@example.com',
        'password' => 'senha1234',
        'accept_terms' => true,
    ])->assertStatus(409);
});

it('rejeita login com senha incorreta', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);

    $this->postJson('/api/v1/login', [
        'email' => 'maria@example.com',
        'password' => 'senha-errada',
    ])->assertStatus(401);
});


/** Faz cada requisição como se fosse nova (o guard do Sanctum guarda o usuário entre chamadas no teste). */
function asToken($test, string $token)
{
    app('auth')->forgetGuards();

    return $test->withHeaders(['Authorization' => "Bearer {$token}"]);
}

function loginAs($test, string $email = 'maria@example.com', string $password = 'senha1234'): array
{
    app('auth')->forgetGuards();

    return $test->postJson('/api/v1/login', compact('email', 'password'))->assertOk()->json();
}

it('login com senha certa devolve só um token provisório, mesmo sem 2FA configurado', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);

    $login = loginAs($this);

    expect($login['requires_2fa'])->toBeTrue()
        ->and($login['two_factor_enabled'])->toBeFalse();

    $stored = PersonalAccessToken::findToken($login['token']);
    expect($stored->abilities)->toBe([TwoFactorTokens::PENDING])
        ->and($stored->expires_at)->not->toBeNull();
});

it('token provisório não abre nenhuma rota protegida (2FA não pode ser pulado)', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $token = loginAs($this)['token'];

    asToken($this, $token)->getJson('/api/v1/me')->assertStatus(403);
    asToken($this, $token)->getJson('/api/v1/profiles')->assertStatus(403);
    asToken($this, $token)->postJson('/api/v1/profiles', ['type' => 'pf', 'name' => 'Pessoal'])->assertStatus(403);
});

it('token completo não serve para as rotas da segunda etapa', function () {
    $user = User::factory()->create();

    asToken($this, fullToken($user))->postJson('/api/v1/2fa/verify', ['code' => '123456'])->assertStatus(401);
});

it('fluxo completo: senha, configurar 2FA, confirmar código e só então acessar', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $pending = loginAs($this)['token'];

    $setup = asToken($this, $pending)->postJson('/api/v1/2fa/setup')
        ->assertOk()
        ->assertJsonStructure(['qr_code_uri', 'secret_key', 'recovery_codes'])
        ->json();
    expect($setup['recovery_codes'])->toHaveCount(8);

    // Antes de confirmar, o 2FA ainda não está ativo.
    expect(User::first()->two_factor_enabled)->toBeFalse();

    asToken($this, $pending)->postJson('/api/v1/2fa/verify', ['code' => '000000'])->assertStatus(401);

    $verified = asToken($this, $pending)->postJson('/api/v1/2fa/verify', ['code' => totp($setup['secret_key'])])
        ->assertOk()->json();

    expect(User::first()->two_factor_enabled)->toBeTrue();
    expect(PersonalAccessToken::findToken($pending))->toBeNull(); // provisório foi trocado

    asToken($this, $verified['token'])->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.email', 'maria@example.com');
});

it('segredo e códigos de recuperação ficam protegidos no banco', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $setup = asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/setup')->json();

    $row = DB::table('users')->first();
    expect($row->two_factor_secret)->not->toContain($setup['secret_key']);
    foreach ($setup['recovery_codes'] as $code) {
        expect($row->recovery_codes)->not->toContain($code);
    }
});

it('usuário com 2FA ativo precisa do código a cada login', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $setup = asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/setup')->json();
    asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/verify', ['code' => totp($setup['secret_key'])])->assertOk();

    $login = loginAs($this);
    expect($login['requires_2fa'])->toBeTrue()->and($login['two_factor_enabled'])->toBeTrue();
    asToken($this, $login['token'])->getJson('/api/v1/me')->assertStatus(403);

    // Não dá para refazer o setup (trocar o segredo) só com a senha.
    asToken($this, $login['token'])->postJson('/api/v1/2fa/setup')->assertStatus(409);
});

it('o mesmo código TOTP não pode ser usado duas vezes', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $setup = asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/setup')->json();
    $code = totp($setup['secret_key']);
    asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/verify', compact('code'))->assertOk();

    asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/verify', compact('code'))->assertStatus(401);
});

it('código de recuperação libera uma vez e depois deixa de valer', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $setup = asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/setup')->json();
    asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/verify', ['code' => totp($setup['secret_key'])])->assertOk();
    $recovery = $setup['recovery_codes'][0];

    $ok = asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/recovery', ['recovery_code' => $recovery])->assertOk()->json();
    asToken($this, $ok['token'])->getJson('/api/v1/me')->assertOk();

    $this->travel(2)->minutes(); // sai da janela do limite de 5 tentativas/min da segunda etapa
    asToken($this, loginAs($this)['token'])->postJson('/api/v1/2fa/recovery', ['recovery_code' => $recovery])->assertStatus(401);
});

it('código de recuperação não ativa um 2FA que nunca foi confirmado', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $pending = loginAs($this)['token'];
    $setup = asToken($this, $pending)->postJson('/api/v1/2fa/setup')->json();

    asToken($this, $pending)->postJson('/api/v1/2fa/recovery', ['recovery_code' => $setup['recovery_codes'][0]])->assertStatus(409);
});

it('token provisório expira em 10 minutos', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $pending = loginAs($this)['token'];

    $this->travel(11)->minutes();
    asToken($this, $pending)->postJson('/api/v1/2fa/setup')->assertStatus(401);
});

it('limita tentativas de login a 5 por minuto', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/login', ['email' => 'maria@example.com', 'password' => 'errada'])->assertStatus(401);
    }
    $this->postJson('/api/v1/login', ['email' => 'maria@example.com', 'password' => 'senha1234'])->assertStatus(429);
});

it('logout revoga o token', function () {
    $user = User::factory()->create();
    $token = fullToken($user);

    asToken($this, $token)->postJson('/api/v1/logout')->assertNoContent();
    asToken($this, $token)->getJson('/api/v1/me')->assertStatus(401);
});

it('cadastro com e-mail já existente responde 409', function () {
    User::factory()->create(['email' => 'repetido@example.com']);

    $this->postJson('/api/v1/register', ['name' => 'Outra', 'email' => 'Repetido@example.com', 'password' => 'senha1234', 'password_confirmation' => 'senha1234', 'accept_terms' => true])
        ->assertStatus(409)->assertJsonPath('error.message', 'Este e-mail já está cadastrado.');
});

it('cadastro conclui mesmo se o e-mail de verificação falhar', function () {
    Illuminate\Support\Facades\Mail::shouldReceive('raw')->andThrow(new RuntimeException('SMTP fora do ar'));

    $this->postJson('/api/v1/register', ['name' => 'Bia', 'email' => 'bia@example.com', 'password' => 'senha1234', 'accept_terms' => true])
        ->assertCreated();
});
