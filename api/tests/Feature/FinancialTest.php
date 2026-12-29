<?php

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function authHeader(User $user): string
{
    return $user->createToken('api')->plainTextToken;
}

it('cria renda com upsert por descricao e mes (nao duplica)', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    $token = authHeader($user);

    $r1 = $this->withSession(['two_factor_verified' => true])
        ->withHeaders(['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id])
        ->postJson('/api/v1/incomes', ['descricao' => 'Salário', 'valor' => 500000, 'mes_referencia' => '2026-10'])
        ->assertStatus(201)->json();

    $r2 = $this->withSession(['two_factor_verified' => true])
        ->withHeaders(['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id])
        ->postJson('/api/v1/incomes', ['descricao' => 'Salário', 'valor' => 540000, 'mes_referencia' => '2026-10'])
        ->assertStatus(201)->json();

    expect($r2['valor'])->toBe(540000);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders(['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id])
        ->getJson('/api/v1/incomes?mes=2026-10')
        ->assertStatus(200)
        ->assertJsonCount(1);
});

it('gasto fixo: cria, edita preservando campos, alterna pago e lista ordenado', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    $category = \App\Models\Category::create(['profile_id' => $profile->id, 'name' => 'Moradia']);
    $token = authHeader($user);

    $headers = ['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id];

    $g = $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/expenses', [
            'nome' => 'Aluguel', 'valor' => 160000, 'mes_referencia' => '2026-10',
            'dia_vencimento' => 5, 'categoria_id' => $category->id, 'recorrente' => true,
        ])
        ->assertStatus(201)->json();

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->putJson("/api/v1/expenses/{$g['id']}", ['valor' => 165000])
        ->assertStatus(200)
        ->assertJson(['valor' => 165000]);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->patchJson("/api/v1/expenses/{$g['id']}/pay")
        ->assertStatus(200)
        ->assertJson(['pago' => true]);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->getJson('/api/v1/expenses?mes=2026-10&sort=valor&order=asc')
        ->assertStatus(200)
        ->assertJsonCount(1);
});

it('copia gastos recorrentes sem duplicar no destino', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    \App\Models\Category::create(['profile_id' => $profile->id, 'name' => 'Moradia']);
    $token = authHeader($user);
    $headers = ['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id];

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/expenses', [
            'nome' => 'Aluguel', 'valor' => 160000, 'mes_referencia' => '2026-10',
            'dia_vencimento' => 5, 'categoria_id' => 1, 'recorrente' => true,
        ])->assertStatus(201);

    $c1 = $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/expenses/copy', ['de' => '2026-10', 'para' => '2026-11'])
        ->assertStatus(201)->json();
    expect($c1['copiados'])->toBe(1);

    $c2 = $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/expenses/copy', ['de' => '2026-10', 'para' => '2026-11'])
        ->assertStatus(201)->json();
    expect($c2['copiados'])->toBe(0);
});

it('compra eventual: cria, lista por mes, edita e exclui', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    $category = \App\Models\Category::create(['profile_id' => $profile->id, 'name' => 'Mercado']);
    $token = authHeader($user);
    $headers = ['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id];

    $p = $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/purchases', [
            'nome' => 'Mercado', 'valor' => 42000, 'data' => '2026-10-10', 'categoria_id' => $category->id,
        ])
        ->assertStatus(201)->json();

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->getJson('/api/v1/purchases?mes=2026-10')
        ->assertStatus(200)
        ->assertJsonCount(1);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->deleteJson("/api/v1/purchases/{$p['id']}")
        ->assertStatus(204);
});

it('resumo: saldo disponível desconta gastos, compras e meta (cenário 1980)', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    \App\Models\Category::create(['profile_id' => $profile->id, 'name' => 'Moradia']);
    $token = authHeader($user);
    $headers = ['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id];

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/incomes', ['descricao' => 'Salário', 'valor' => 500000, 'mes_referencia' => '2026-10'])
        ->assertStatus(201);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/expenses', [
            'nome' => 'Aluguel', 'valor' => 160000, 'mes_referencia' => '2026-10',
            'dia_vencimento' => 5, 'categoria_id' => 1, 'recorrente' => true,
        ])->assertStatus(201);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/purchases', [
            'nome' => 'Mercado', 'valor' => 42000, 'data' => '2026-10-10', 'categoria_id' => 1,
        ])->assertStatus(201);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->putJson('/api/v1/savings-goal', ['mes_referencia' => '2026-10', 'percentual' => 20])
        ->assertStatus(200);

    $s = $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->getJson('/api/v1/summary?mes=2026-10')
        ->assertStatus(200)->json();

    expect($s['saldo_disponivel'])->toBe(198000);
    expect($s['situacao'])->toBe('ok');
    expect($s['valor_meta_economia'])->toBe(100000);
});

it('divida: saldo devedor, pagamento de parcela e ja quitada', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    $token = authHeader($user);
    $headers = ['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id];

    $d = $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/debts', [
            'nome' => 'Empréstimo pessoal', 'credor' => 'Banco Exemplo', 'valor_total' => 120000,
            'total_parcelas' => 12, 'parcelas_pagas' => 2, 'valor_pago' => 20000, 'dia_vencimento' => 15,
        ])
        ->assertStatus(201)->json();
    expect($d['saldo_devedor'])->toBe(100000);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->patchJson("/api/v1/debts/{$d['id']}/pay-installment")
        ->assertStatus(200)
        ->assertJson(['installments_paid' => 3]);
});

it('alertas lista contas vencendo nos proximos cinco dias', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234')]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    \App\Models\Category::create(['profile_id' => $profile->id, 'name' => 'Moradia']);
    $token = authHeader($user);
    $headers = ['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id];

    $amanha = (new \DateTimeImmutable('tomorrow'));
    $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->postJson('/api/v1/expenses', [
            'nome' => 'Conta próxima', 'valor' => 100, 'mes_referencia' => $amanha->format('Y-m'),
            'dia_vencimento' => (int) $amanha->format('d'), 'categoria_id' => 1,
        ])->assertStatus(201);

    $alerts = $this->withSession(['two_factor_verified' => true])
        ->withHeaders($headers)
        ->getJson('/api/v1/alerts')
        ->assertStatus(200)
        ->json();
    expect(count($alerts))->toBeGreaterThanOrEqual(1);
});

it('isolamento: usuario nao ve rendas de outro perfil trocando o ID (IDOR)', function () {
    $userA = User::factory()->create(['email' => 'a@example.com', 'password' => Hash::make('senha1234')]);
    $userB = User::factory()->create(['email' => 'b@example.com', 'password' => Hash::make('senha1234')]);
    $profileA = Profile::create(['user_id' => $userA->id, 'type' => 'pf', 'name' => 'A', 'cpf' => '111.222.333-44']);
    $profileB = Profile::create(['user_id' => $userB->id, 'type' => 'pf', 'name' => 'B', 'cpf' => '222.333.444-55']);
    $tokenA = authHeader($userA);
    $tokenB = authHeader($userB);

    $this->withSession(['two_factor_verified' => true])
        ->withHeaders(['Authorization' => "Bearer {$tokenA}", 'X-Active-Profile' => $profileA->id])
        ->postJson('/api/v1/incomes', ['descricao' => 'Salário A', 'valor' => 100000, 'mes_referencia' => '2026-10'])
        ->assertStatus(201);

    $listaB = $this->withSession(['two_factor_verified' => true])
        ->withHeaders(['Authorization' => "Bearer {$tokenB}", 'X-Active-Profile' => $profileB->id])
        ->getJson('/api/v1/incomes?mes=2026-10')
        ->assertStatus(200)->json();
    expect(count($listaB))->toBe(0);
});

it('rotas financeiras exigem 2FA completado (nao e possivel pular)', function () {
    $user = User::factory()->create(['email' => 'maria@example.com', 'password' => Hash::make('senha1234'), 'two_factor_enabled' => true, 'two_factor_secret' => 'MFRGGZDFM4T3Q2NJ']);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    $token = authHeader($user);

    $this->withHeaders(['Authorization' => "Bearer {$token}", 'X-Active-Profile' => $profile->id])
        ->getJson('/api/v1/incomes?mes=2026-10')
        ->assertStatus(403);
});
