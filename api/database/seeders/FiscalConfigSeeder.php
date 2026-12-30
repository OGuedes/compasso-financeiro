<?php

namespace Database\Seeders;

use App\Models\FiscalConfig;
use Illuminate\Database\Seeder;

/** Grava os valores padrão de config/fiscal.php (a confirmar) sem sobrescrever ajustes feitos no banco. */
class FiscalConfigSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('fiscal.defaults') as $year => $values) {
            $confirmed = (bool) ($values['confirmed'] ?? false);
            unset($values['confirmed']);
            FiscalConfig::firstOrCreate(['year' => $year], $values + ['confirmed_at' => $confirmed ? now() : null]);
        }
    }
}
