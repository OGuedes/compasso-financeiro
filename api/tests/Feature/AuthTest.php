<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('cadastra um usuário com e-mail não verificado', function () {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'Maria da Silva',
        'email' => 'maria@example.com',
        'password' => 'senha1234',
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
    ])->assertStatus(422);
});

it('rejeita login com senha incorreta', function () {
    User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);

    $this->postJson('/api/v1/login', [
        'email' => 'maria@example.com',
        'password' => 'senha-errada',
    ])->assertStatus(401);
});

it('faz login sem 2FA e retorna token', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'maria@example.com',
        'password' => 'senha1234',
    ]);

    $response->assertStatus(200)
        ->assertJson(['requires_2fa' => false, 'two_factor_enabled' => false])
        ->assertJsonStructure(['token']);
});

it('configura o 2FA e gera QR code, chave e códigos de recuperação', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);

    $token = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/2fa/setup')
        ->assertStatus(200)
        ->assertJsonStructure([
            'qr_code_uri',
            'secret_key',
            'recovery_codes',
            'message',
        ])
        ->assertJsonCount(8, 'recovery_codes');
});

it('ativa o 2FA ao confirmar o código do app autenticador', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $token = $user->createToken('api')->plainTextToken;

    $setup = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/2fa/setup')
        ->assertStatus(200)
        ->json();

    $google2fa = app('pragmarx.google2fa');
    $otp = $google2fa->getCurrentOtp($setup['secret_key']);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/2fa/verify', ['code' => $otp])
        ->assertStatus(200)
        ->assertJson(['message' => '2FA ativado com sucesso. Guarde os códigos de recuperação.']);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'two_factor_enabled' => true,
    ]);
});

it('exige 2FA no login quando o usuário já o ativou', function () {
    $user = User::factory()->create([
        'email' => 'maria@example.com',
        'password' => Hash::make('senha1234'),
        'two_factor_enabled' => true,
        'two_factor_secret' => 'MFRGGZDFM4T3Q2NJ', // chave fixa para teste
    ]);

    $response = $this->postJson('/api/v1/login', [
        'email' => 'maria@example.com',
        'password' => 'senha1234',
    ]);

    $response->assertStatus(200)
        ->assertJson(['requires_2fa' => true, 'two_factor_enabled' => true])
        ->assertJsonMissing(['token']);
});

it('libera o token apenas após verificar o 2FA no login', function () {
    $google2fa = app('pragmarx.google2fa');
    $user = User::factory()->create([
        'email' => 'maria@example.com',
        'password' => Hash::make('senha1234'),
        'two_factor_enabled' => true,
        'two_factor_secret' => $google2fa->generateSecretKey(),
    ]);

    $this->postJson('/api/v1/login', [
        'email' => 'maria@example.com',
        'password' => 'senha1234',
    ])->assertStatus(200)->assertJson(['requires_2fa' => true]);

    $otp = $google2fa->getCurrentOtp($user->two_factor_secret);

    $response = $this->postJson('/api/v1/2fa/verify', ['code' => $otp]);
    $response->assertStatus(200)->assertJsonStructure(['token']);
});

it('não permite acessar rota protegida sem completar o 2FA', function () {
    $google2fa = app('pragmarx.google2fa');
    $user = User::factory()->create([
        'email' => 'maria@example.com',
        'password' => Hash::make('senha1234'),
        'two_factor_enabled' => true,
        'two_factor_secret' => $google2fa->generateSecretKey(),
    ]);

    // Login sem completar o 2FA: não há token válido de sessão 2FA
    $token = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/me')
        ->assertStatus(403)
        ->assertJson(['error' => ['message' => 'A segunda etapa (2FA) é obrigatória. Complete a verificação para continuar.']]);
});

it('permite acessar rota protegida após completar o 2FA', function () {
    $google2fa = app('pragmarx.google2fa');
    $user = User::factory()->create([
        'email' => 'maria@example.com',
        'password' => Hash::make('senha1234'),
        'two_factor_enabled' => true,
        'two_factor_secret' => $google2fa->generateSecretKey(),
    ]);

    $this->postJson('/api/v1/login', [
        'email' => 'maria@example.com',
        'password' => 'senha1234',
    ]);

    $otp = $google2fa->getCurrentOtp($user->two_factor_secret);
    $verify = $this->postJson('/api/v1/2fa/verify', ['code' => $otp])
        ->assertStatus(200)
        ->json();

    $this->withHeader('Authorization', "Bearer {$verify['token']}")
        ->getJson('/api/v1/me')
        ->assertStatus(200)
        ->assertJson(['user' => ['email' => 'maria@example.com']]);
});

it('autoriza acesso usando um código de recuperação', function () {
    $google2fa = app('pragmarx.google2fa');
    $recoveryCodes = ['abc123def', 'fed321cba'];
    $user = User::factory()->create([
        'email' => 'maria@example.com',
        'password' => Hash::make('senha1234'),
        'two_factor_enabled' => true,
        'two_factor_secret' => $google2fa->generateSecretKey(),
        'recovery_codes' => json_encode($recoveryCodes),
    ]);

    $this->postJson('/api/v1/login', [
        'email' => 'maria@example.com',
        'password' => 'senha1234',
    ])->assertStatus(200)->assertJson(['requires_2fa' => true]);

    $response = $this->postJson('/api/v1/2fa/recovery', ['recovery_code' => 'abc123def']);
    $response->assertStatus(200)->assertJsonStructure(['token']);

    // código de recuperação é de uso único (removido do banco)
    $user->refresh();
    $codes = json_decode($user->recovery_codes, true) ?? [];
    $this->assertCount(1, $codes);
    $this->assertNotContains('abc123def', $codes);
    // sessão de 2FA já foi limpa, então nova tentativa não tem pendência
    $this->postJson('/api/v1/2fa/recovery', ['recovery_code' => 'abc123def'])
        ->assertStatus(400);
});

it('desloga o usuário e revoga o token', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $token = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/logout')
        ->assertStatus(204);

    // token revogado: não há mais tokens pessoais do usuário
    $this->assertDatabaseCount('personal_access_tokens', 0);
});
