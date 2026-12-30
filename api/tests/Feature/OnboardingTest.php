<?php

use App\Models\Profile;
use App\Models\ProfileTool;
use App\Models\User;

function onboardingActor(string $type = 'pf', string $email = 'ana@example.com'): array
{
    $user = User::factory()->create(['email' => $email]);
    $token = fullToken($user);
    $headers = ['Authorization' => "Bearer {$token}"];
    // Cria pelo endpoint real, que já gera a linha de ferramentas.
    $profile = test()->withHeaders($headers)->postJson('/api/v1/profiles', $type === 'pf'
        ? ['type' => 'pf', 'name' => 'Pessoal', 'cpf' => '529.982.247-25']
        : ['type' => 'pj', 'name' => 'Minha MEI', 'cnpj' => '11.222.333/0001-81'])->assertCreated()->json('profile');

    return [$user, $profile, $headers + ['X-Active-Profile' => $profile['id']]];
}

it('perfil novo começa com o primeiro acesso pendente (CA-1.9-1)', function () {
    [, , $headers] = onboardingActor();

    $this->withHeaders($headers)->getJson('/api/v1/onboarding')
        ->assertOk()
        ->assertJsonPath('pending', true)
        ->assertJsonPath('tools.planning', true)
        ->assertJsonPath('tools.ir', false);
});

it('salvar ferramentas grava profile_tools, conclui o primeiro acesso e guarda a finalidade', function () {
    [$user, $profile, $headers] = onboardingActor();

    $this->withHeaders($headers)->putJson('/api/v1/onboarding/tools', ['purpose' => 'both', 'tools' => ['ir' => true, 'receipts_ai' => true]])
        ->assertOk()
        ->assertJsonPath('pending', false)
        ->assertJsonPath('tools.ir', true)
        ->assertJsonPath('tools.receipts_ai', true)
        ->assertJsonPath('purpose', 'both');

    $row = ProfileTool::withoutGlobalScopes()->where('profile_id', $profile['id'])->first();
    expect($row->ir)->toBeTrue()->and($row->completed_at)->not->toBeNull()
        ->and($user->refresh()->purpose)->toBe('both');
});

it('planejamento fica sempre ligado e PF não liga DAS', function () {
    [, , $headers] = onboardingActor('pf');

    $this->withHeaders($headers)->putJson('/api/v1/onboarding/tools', ['tools' => ['planning' => false, 'das' => true]])
        ->assertJsonPath('tools.planning', true)
        ->assertJsonPath('tools.das', false);
    $this->withHeaders($headers)->getJson('/api/v1/onboarding')->assertJsonMissing(['key' => 'das']);
});

it('PJ pode ligar DAS e mudar depois em Configurações (CA-1.9-3)', function () {
    [, , $headers] = onboardingActor('pj', 'mei@example.com');

    $this->withHeaders($headers)->putJson('/api/v1/onboarding/tools', ['tools' => ['das' => true]])->assertJsonPath('tools.das', true);
    $this->withHeaders($headers)->putJson('/api/v1/onboarding/tools', ['tools' => ['das' => false, 'ir' => true]])
        ->assertJsonPath('tools.das', false)->assertJsonPath('tools.ir', true)->assertJsonPath('pending', false);
});

it('recusa ferramenta desconhecida e finalidade inválida', function () {
    [, , $headers] = onboardingActor();

    $this->withHeaders($headers)->putJson('/api/v1/onboarding/tools', ['tools' => ['foguete' => true]])->assertStatus(422);
    $this->withHeaders($headers)->putJson('/api/v1/onboarding/tools', ['purpose' => 'outro', 'tools' => []])->assertStatus(422);
});

it('isolamento: as ferramentas são do perfil ativo, e perfil alheio não vale como ativo', function () {
    [, $ana, $anaHeaders] = onboardingActor('pf', 'ana@example.com');
    app('auth')->forgetGuards();
    [, , $biaHeaders] = onboardingActor('pf', 'bia@example.com');

    app('auth')->forgetGuards();
    $this->withHeaders(['Authorization' => $biaHeaders['Authorization'], 'X-Active-Profile' => $ana['id']])
        ->putJson('/api/v1/onboarding/tools', ['tools' => ['ir' => true]])->assertStatus(422);

    expect(ProfileTool::withoutGlobalScopes()->where('profile_id', $ana['id'])->first()->ir)->toBeFalse();
});
