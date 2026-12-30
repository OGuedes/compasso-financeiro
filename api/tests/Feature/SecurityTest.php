<?php

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
| T-035: testes de segurança obrigatórios (CA-1.3-3, CA-1.3-4, CA-1.2-6).
| IDOR por troca de ID, 2FA não pulável, limite de tentativas e acesso após revogação.
*/

function secActor(string $email, string $type = 'pf'): array
{
    $user = User::factory()->create(['email' => $email]);
    $profile = Profile::create($type === 'pf'
        ? ['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '52998224725', 'is_active' => true]
        : ['user_id' => $user->id, 'type' => 'pj', 'name' => 'MEI', 'cnpj' => '11222333000181', 'is_active' => true]);

    return [$user, $profile, ['Authorization' => 'Bearer ' . fullToken($user), 'X-Active-Profile' => $profile->id]];
}

/** Cria um registro de cada tipo e devolve [recurso => id]. */
function secSeed($test, array $headers): array
{
    $c = fn ($url, $body) => $test->withHeaders($headers)->postJson($url, $body)->assertCreated()->json('id');

    return [
        'expenses' => $c('/api/v1/expenses', ['nome' => 'Aluguel', 'valor' => 160000, 'mes_referencia' => '2026-10', 'dia_vencimento' => 5]),
        'purchases' => $c('/api/v1/purchases', ['nome' => 'Mercado', 'valor' => 42000, 'data' => '2026-10-10']),
        'debts' => $c('/api/v1/debts', ['nome' => 'Empréstimo', 'credor' => 'Banco', 'valor_total' => 120000, 'total_parcelas' => 12, 'parcelas_pagas' => 0, 'valor_pago' => 0, 'dia_vencimento' => 15]),
        'ir/assets' => $c('/api/v1/ir/assets', ['group' => '02', 'code' => '01', 'description' => 'Carro', 'acquisition_date' => '2025-03-10', 'acquisition_amount_cents' => 5000000, 'situation_dec_31' => ['2025' => 5000000], 'owner_cpf_cnpj' => '529.982.247-25']),
        'ir/deductibles' => $c('/api/v1/ir/deductibles', ['type' => 'educacao', 'description' => 'Escola', 'amount_cents' => 300000, 'year' => 2026, 'recipient_cpf_cnpj' => '11.222.333/0001-81']),
    ];
}

function forget(): void
{
    app('auth')->forgetGuards();
}

it('IDOR: usuário B não lê, edita nem exclui registros de A trocando o ID', function () {
    [, , $a] = secActor('a@example.com');
    $ids = secSeed($this, $a);
    forget();
    [, , $b] = secActor('b@example.com');

    foreach ($ids as $resource => $id) {
        forget();
        if (str_starts_with($resource, 'ir/')) {
            $this->withHeaders($b)->getJson("/api/v1/{$resource}/{$id}")->assertNotFound();
        }
        $body = [
            'expenses' => ['valor' => 1],
            'purchases' => ['nome' => 'X', 'valor' => 1, 'data' => '2026-10-10'],
            'debts' => ['nome' => 'X', 'credor' => 'Y', 'valor_total' => 1000, 'total_parcelas' => 1, 'parcelas_pagas' => 0, 'valor_pago' => 0, 'dia_vencimento' => 1],
            'ir/assets' => ['description' => 'X'],
            'ir/deductibles' => ['description' => 'X'],
        ][$resource];
        $this->withHeaders($b)->putJson("/api/v1/{$resource}/{$id}", $body)->assertNotFound();
        $this->withHeaders($b)->deleteJson("/api/v1/{$resource}/{$id}")->assertNotFound();
    }
    forget();
    $this->withHeaders($b)->patchJson("/api/v1/expenses/{$ids['expenses']}/pay")->assertNotFound();
    $this->withHeaders($b)->patchJson("/api/v1/debts/{$ids['debts']}/pay-installment")->assertNotFound();

    // A continua com tudo intacto.
    forget();
    $this->withHeaders($a)->getJson('/api/v1/expenses?mes=2026-10')->assertJsonPath('0.nome', 'Aluguel');
    $this->withHeaders($a)->getJson("/api/v1/ir/assets/{$ids['ir/assets']}")->assertOk()->assertJsonPath('description', 'Carro');
});

it('IDOR: B não vê nada de A nas listas, nem usando o perfil de A como ativo', function () {
    [, $profileA, $a] = secActor('a@example.com');
    secSeed($this, $a);
    forget();
    [, , $b] = secActor('b@example.com');
    $asA = ['X-Active-Profile' => $profileA->id] + $b;

    foreach ([$b, $asA] as $headers) {
        forget();
        expect($this->withHeaders($headers)->getJson('/api/v1/expenses?mes=2026-10')->json())->toBeIn([[], null]);
        forget();
        expect($this->withHeaders($headers)->getJson('/api/v1/ir/assets')->json('data') ?? [])->toBe([]);
    }
    forget();
    $this->withHeaders($b)->getJson("/api/v1/profiles/{$profileA->id}")->assertForbidden();
    $this->withHeaders($b)->postJson("/api/v1/profiles/{$profileA->id}/switch")->assertForbidden();
});

it('isolamento entre perfis do mesmo usuário (PF não vê dados da PJ)', function () {
    [$user, , $pf] = secActor('a@example.com');
    $pj = Profile::create(['user_id' => $user->id, 'type' => 'pj', 'name' => 'MEI', 'cnpj' => '11222333000181', 'is_active' => true]);
    $ids = secSeed($this, $pf);

    forget();
    $pjHeaders = ['X-Active-Profile' => $pj->id] + $pf;
    $this->withHeaders($pjHeaders)->deleteJson("/api/v1/expenses/{$ids['expenses']}")->assertNotFound();
    expect($this->withHeaders($pjHeaders)->getJson('/api/v1/expenses?mes=2026-10')->json())->toBeIn([[], null]);
});

it('2FA não pulável: token provisório e token sem 2FA recebem 403 em todas as rotas financeiras', function () {
    $user = User::factory()->create(['email' => 'p@example.com']);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pj', 'name' => 'MEI', 'cnpj' => '11222333000181', 'is_active' => true]);
    $pending = $user->createToken('pending', ['2fa:pending'])->plainTextToken;
    $star = $user->createToken('legacy', ['*'])->plainTextToken;

    $routes = ['/api/v1/summary', '/api/v1/expenses', '/api/v1/purchases', '/api/v1/debts', '/api/v1/incomes', '/api/v1/savings-goal',
        '/api/v1/categories', '/api/v1/alerts', '/api/v1/ir/assets', '/api/v1/ir/deductibles', '/api/v1/pj/das', '/api/v1/onboarding', '/api/v1/profiles'];

    foreach ([$pending, $star] as $token) {
        foreach ($routes as $route) {
            forget();
            $this->withHeaders(['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id])
                ->getJson($route)->assertForbidden();
        }
    }
    forget();
    $this->withHeaders(['Authorization' => "Bearer {$pending}", 'X-Active-Profile' => $profile->id])
        ->postJson('/api/v1/expenses', ['nome' => 'X', 'valor' => 100, 'mes_referencia' => '2026-10', 'dia_vencimento' => 1])->assertForbidden();
});

it('sem token, rotas financeiras devolvem 401', function () {
    foreach (['/api/v1/summary', '/api/v1/expenses', '/api/v1/ir/assets', '/api/v1/pj/das'] as $route) {
        $this->getJson($route)->assertUnauthorized();
    }
});

it('rate limiting: 6ª tentativa de login no minuto recebe 429', function () {
    User::factory()->create(['email' => 'r@example.com', 'password' => Hash::make('senha1234')]);
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/login', ['email' => 'r@example.com', 'password' => 'errada'])->assertStatus(401);
    }
    $this->postJson('/api/v1/login', ['email' => 'r@example.com', 'password' => 'senha1234'])->assertStatus(429);
});

it('rate limiting: 6ª tentativa de código 2FA no minuto recebe 429', function () {
    $user = User::factory()->create(['email' => 't@example.com']);
    $user->forceFill(['two_factor_secret' => app('pragmarx.google2fa')->generateSecretKey(), 'two_factor_enabled' => true])->save();
    $pending = $user->createToken('pending', ['2fa:pending'], now()->addMinutes(10))->plainTextToken;

    for ($i = 0; $i < 5; $i++) {
        forget();
        $this->withToken($pending)->postJson('/api/v1/2fa/verify', ['code' => '000000'])->assertStatus(401);
    }
    forget();
    $this->withToken($pending)->postJson('/api/v1/2fa/verify', ['code' => totp($user->two_factor_secret)])->assertStatus(429);
});

it('acesso após revogação: perfil desativado ou excluído não mostra mais dados', function () {
    [, $profile, $a] = secActor('a@example.com');
    $ids = secSeed($this, $a);

    $profile->forceFill(['is_active' => false])->save();
    forget();
    expect($this->withHeaders($a)->getJson('/api/v1/expenses?mes=2026-10')->json())->toBeIn([[], null]);
    $this->withHeaders($a)->getJson("/api/v1/ir/assets/{$ids['ir/assets']}")->assertNotFound();
    $this->withHeaders($a)->deleteJson("/api/v1/purchases/{$ids['purchases']}")->assertNotFound();

    forget();
    $this->withHeaders($a)->postJson('/api/v1/logout')->assertSuccessful();
    forget();
    $this->withHeaders($a)->getJson('/api/v1/summary')->assertUnauthorized();
});

it('CORS só libera a origem do site', function () {
    config(['cors.allowed_origins' => ['https://app.exemplo.com']]);

    // O serviço de CORS guarda a configuração na primeira requisição: uma por teste.
    // Com uma origem só, o cabeçalho sempre traz a origem do site; o navegador bloqueia as outras.
    $origin = $this->withHeaders(['Origin' => 'https://malicioso.exemplo'])->getJson('/api/v1/health')
        ->headers->get('Access-Control-Allow-Origin');
    expect($origin)->not->toBe('https://malicioso.exemplo')->not->toBe('*');
});

it('CORS responde à origem do site', function () {
    config(['cors.allowed_origins' => ['https://app.exemplo.com']]);

    $this->withHeaders(['Origin' => 'https://app.exemplo.com'])->getJson('/api/v1/health')
        ->assertHeader('Access-Control-Allow-Origin', 'https://app.exemplo.com');
});

it('errar a senha não trava o código do 2FA (contadores separados)', function () {
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/login', ['email' => 'ninguem@example.com', 'password' => 'errada'])->assertStatus(401);
    }
    $this->postJson('/api/v1/login', ['email' => 'ninguem@example.com', 'password' => 'errada'])->assertStatus(429);

    $user = App\Models\User::factory()->create();
    $pending = App\Support\TwoFactorTokens::issuePending($user);
    $this->withToken($pending)->postJson('/api/v1/2fa/setup')->assertOk();
});
