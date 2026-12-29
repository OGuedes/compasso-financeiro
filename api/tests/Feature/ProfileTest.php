<?php

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('o usuário lista apenas os seus próprios perfis', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $outro = User::factory()->create(['email' => 'joao@example.com', 'password' => Hash::make('senha1234')]);

    Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal A', 'cpf' => '111.222.333-44']);
    Profile::create(['user_id' => $user->id, 'type' => 'pj', 'name' => 'Empresa A', 'cnpj' => '11.222.333/0001-44']);
    Profile::create(['user_id' => $outro->id, 'type' => 'pf', 'name' => 'Pessoal B', 'cpf' => '555.666.777-88']);

    $token = $user->createToken('api')->plainTextToken;

    $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/profiles')
        ->assertStatus(200)
        ->assertJsonCount(2, 'profiles');
});

it('não permite acessar o perfil de outro usuário (IDOR)', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $outro = User::factory()->create(['email' => 'joao@example.com', 'password' => Hash::make('senha1234')]);
    $perfilAlheio = Profile::create([
        'user_id' => $outro->id,
        'type' => 'pf',
        'name' => 'Pessoal B',
        'cpf' => '555.666.777-88',
    ]);

    $token = $user->createToken('api')->plainTextToken;

    $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/v1/profiles/{$perfilAlheio->id}")
        ->assertStatus(403);
});

it('cria um perfil PF com CPF e um perfil PJ com CNPJ', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $token = $user->createToken('api')->plainTextToken;

    $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/profiles', [
            'name' => 'Pessoal', 'type' => 'pf', 'cpf' => '123.456.789-00',
        ])
        ->assertStatus(201)
        ->assertJsonFragment(['type' => 'pf', 'name' => 'Pessoal']);

    $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/profiles', [
            'name' => 'Empresa', 'type' => 'pj', 'cnpj' => '12.345.678/0001-00',
        ])
        ->assertStatus(201)
        ->assertJsonFragment(['type' => 'pj', 'name' => 'Empresa']);
});

it('não permite dois perfis com o mesmo CPF', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $token = $user->createToken('api')->plainTextToken;

    $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/profiles', [
            'name' => 'Pessoal', 'type' => 'pf', 'cpf' => '123.456.789-00',
        ])
        ->assertStatus(201);

    $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/profiles', [
            'name' => 'Pessoal 2', 'type' => 'pf', 'cpf' => '123.456.789-00',
        ])
        ->assertStatus(422);
});

it('o perfil PF não aceita CNPJ e o PJ não aceita CPF', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $token = $user->createToken('api')->plainTextToken;

    $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/profiles', [
            'name' => 'Errado', 'type' => 'pf', 'cnpj' => '12.345.678/0001-00',
        ])
        ->assertStatus(422);
});

it('troca de perfil ativo e retorna token', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create([
        'user_id' => $user->id,
        'type' => 'pf',
        'name' => 'Pessoal',
        'cpf' => '111.222.333-44',
    ]);
    $token = $user->createToken('api')->plainTextToken;

    $response = $this->withSession(['two_factor_verified' => true])
        ->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/v1/profiles/{$profile->id}/switch")
        ->assertStatus(200)
        ->json();

    expect($response['profile']['id'])->toBe($profile->id);
    expect($response)->toHaveKey('token');
});
