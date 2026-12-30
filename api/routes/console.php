<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lembrete dos valores fiscais do MEI (ver app/Console/Commands/FiscalCheck.php)
Schedule::command('fiscal:check')->dailyAt('08:00');

// Exclusão definitiva das contas após 30 dias (T-101)
Schedule::command('accounts:purge')->dailyAt('03:00');
