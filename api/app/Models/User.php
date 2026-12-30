<?php

namespace App\Models;

use App\Models\Device;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'is_admin', 'purpose', 'password', 'two_factor_enabled', 'two_factor_secret', 'recovery_codes'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'recovery_codes' => 'encrypted',
            'remembers_2fa_until' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'is_admin' => 'boolean',
            'blocked_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
        ];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }

    public function isTwoFactorEnabled(): bool
    {
        return (bool) $this->two_factor_enabled;
    }

    /** Aparelho confiável ainda válido para esta chave (ou null). */
    public function validDevice(?string $key): ?Device
    {
        if (! $key) {
            return null;
        }

        return $this->devices()
            ->where('fingerprint', Device::hashKey($key))
            ->where('expires_at', '>', now())
            ->first();
    }

    public function acceptedCurrentTerms(): bool
    {
        return \App\Models\TermsAcceptance::where('user_id', $this->id)->where('version', config('legal.terms_version'))->exists();
    }

    public function acceptTerms(\Illuminate\Http\Request $request): void
    {
        \App\Models\TermsAcceptance::create([
            'user_id' => $this->id,
            'version' => config('legal.terms_version'),
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'accepted_at' => now(),
        ]);
    }

    /** Data em que a conta pedida para exclusão será apagada de verdade. */
    public function deletionScheduledFor(): ?\Illuminate\Support\Carbon
    {
        return $this->deletion_requested_at?->copy()->addDays(config('legal.deletion_grace_days'));
    }
}
