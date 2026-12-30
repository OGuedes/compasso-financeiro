<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/* T-008: aparelho confiável por 30 dias após o código 2FA (CA-1.2-5). */

function deviceUser(): User
{
    $user = User::factory()->create(['email' => 'd@example.com', 'password' => Hash::make('senha1234')]);
    $user->forceFill(['two_factor_secret' => app('pragmarx.google2fa')->generateSecretKey(), 'two_factor_enabled' => true])->save();

    return $user;
}

function loginWith($test, ?string $deviceToken = null): array
{
    app('auth')->forgetGuards();

    return $test->postJson('/api/v1/login', array_filter(['email' => 'd@example.com', 'password' => 'senha1234', 'device_token' => $deviceToken]))->assertOk()->json();
}

function verifyCode($test, User $user, string $pending, array $extra = []): array
{
    app('auth')->forgetGuards();

    return $test->withToken($pending)->postJson('/api/v1/2fa/verify', ['code' => totp($user->two_factor_secret)] + $extra)->assertOk()->json();
}

it('código válido marca o aparelho como confiável por 30 dias', function () {
    $user = deviceUser();
    $res = verifyCode($this, $user, loginWith($this)['token']);

    expect($res['device_token'])->toBeString()->toHaveLength(64)->and($res['trusted_days'])->toBe(30);
    $device = Device::first();
    expect($device->expires_at->between(now()->addDays(30)->subMinute(), now()->addDays(30)->addMinute()))->toBeTrue()
        ->and($device->fingerprint)->toBe(hash('sha256', $res['device_token'])); // só o hash fica no banco
});

it('aparelho confiável pula o 2FA no login e o token já é completo', function () {
    $user = deviceUser();
    $key = verifyCode($this, $user, loginWith($this)['token'])['device_token'];

    $login = loginWith($this, $key);
    expect($login['requires_2fa'])->toBeFalse();
    app('auth')->forgetGuards();
    $this->withToken($login['token'])->getJson('/api/v1/me')->assertOk();
});

it('depois de 30 dias, ou com chave errada, o login volta a pedir o código', function () {
    $user = deviceUser();
    $key = verifyCode($this, $user, loginWith($this)['token'])['device_token'];

    expect(loginWith($this, str_repeat('a', 64))['requires_2fa'])->toBeTrue();
    $this->travel(31)->days();
    expect(loginWith($this, $key)['requires_2fa'])->toBeTrue();
});

it('chave de um usuário não serve para outro', function () {
    $user = deviceUser();
    $key = verifyCode($this, $user, loginWith($this)['token'])['device_token'];
    User::factory()->create(['email' => 'outro@example.com', 'password' => Hash::make('senha1234')])
        ->forceFill(['two_factor_secret' => 'X', 'two_factor_enabled' => true])->save();

    app('auth')->forgetGuards();
    $this->postJson('/api/v1/login', ['email' => 'outro@example.com', 'password' => 'senha1234', 'device_token' => $key])
        ->assertOk()->assertJsonPath('requires_2fa', true);
});

it('dá para recusar a confiança e para desconfiar de todos os aparelhos', function () {
    $user = deviceUser();
    $res = verifyCode($this, $user, loginWith($this)['token'], ['trust_device' => false]);
    expect($res['device_token'])->toBeNull();

    \Illuminate\Support\Facades\Cache::flush(); // mesmo código TOTP de novo (proteção contra reuso)
    \Illuminate\Support\Facades\RateLimiter::clear('x');
    $this->travel(2)->minutes();
    $res = verifyCode($this, $user, loginWith($this)['token']);
    app('auth')->forgetGuards();
    $this->withToken($res['token'])->getJson('/api/v1/devices')->assertOk()->assertJsonCount(1);
    $this->withToken($res['token'])->deleteJson('/api/v1/devices')->assertJsonPath('removed', 1);
    expect(loginWith($this, $res['device_token'])['requires_2fa'])->toBeTrue();
});
