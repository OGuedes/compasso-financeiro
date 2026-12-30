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

#[Fillable(['name', 'email', 'purpose', 'password', 'two_factor_enabled', 'two_factor_secret', 'recovery_codes'])]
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

    public function hasValidDevice(string $fingerprint): bool
    {
        return $this->devices()
            ->where('fingerprint', $fingerprint)
            ->where('expires_at', '>', now())
            ->exists();
    }
}
