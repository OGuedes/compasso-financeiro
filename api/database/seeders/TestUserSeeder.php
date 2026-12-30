<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\ProfileTool;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Usuário base para testar à mão: admin@compasso.test / admin.
 * Só roda em ambiente local; nunca em produção.
 * O 2FA continua obrigatório: no primeiro login o app mostra o QR para o autenticador.
 */
class TestUserSeeder extends Seeder
{
    public const EMAIL = 'admin@compasso.test';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('TestUserSeeder ignorado: só roda em ambiente local.');

            return;
        }

        $user = User::updateOrCreate(['email' => self::EMAIL], [
            'name' => 'Admin (teste)',
            'password' => Hash::make('admin'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        \App\Models\TermsAcceptance::firstOrCreate(['user_id' => $user->id, 'version' => config('legal.terms_version')], ['accepted_at' => now()]);

        $profiles = [
            ['type' => 'pf', 'name' => 'Pessoal (admin)', 'cpf' => '52998224725', 'tools' => ['ir' => true]],
            ['type' => 'pj', 'name' => 'MEI (admin)', 'cnpj' => '11222333000181', 'tools' => ['ir' => true, 'das' => true]],
        ];
        foreach ($profiles as $data) {
            $profile = Profile::withoutGlobalScopes()->where('user_id', $user->id)->where('type', $data['type'])->first()
                ?? Profile::create(['user_id' => $user->id, 'type' => $data['type'], 'name' => $data['name'],
                    'cpf' => $data['cpf'] ?? null, 'cnpj' => $data['cnpj'] ?? null, 'is_active' => true]);

            ProfileTool::withoutGlobalScopes()->updateOrCreate(['profile_id' => $profile->id],
                ['planning' => true, 'completed_at' => now()] + $data['tools']);
        }

        $this->command?->info('Usuário de teste: ' . self::EMAIL . ' / admin (configure o 2FA no primeiro login).');
    }
}
