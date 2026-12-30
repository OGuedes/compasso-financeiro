<?php

/*
| Valores fiscais do MEI por ano. TODOS "A CONFIRMAR COM FONTE OFICIAL" (Receita / decreto do
| salário mínimo) antes do uso real. Estes padrões só alimentam a tabela fiscal_config pelo
| seeder (php artisan db:seed --class=FiscalConfigSeeder); o cálculo lê sempre a tabela.
|
| DAS do MEI = salário mínimo × % do INSS + ICMS fixo (comércio/indústria) e/ou ISS fixo (serviços).
| Não depende do faturamento: o faturamento só é usado para o alerta do limite anual.
*/
return [
    'defaults' => [
        2025 => [
            'minimum_wage_cents' => 151800,
            'mei_inss_percent' => '5.00',
            'mei_icms_cents' => 100,
            'mei_iss_cents' => 500,
            'mei_annual_limit_cents' => 8100000,
            'limit_alert_percent' => 80,
            'das_due_day' => 20,
        ],
        2026 => [
            'minimum_wage_cents' => 162100, // a confirmar: decreto do salário mínimo de 2026
            'mei_inss_percent' => '5.00',
            'mei_icms_cents' => 100,
            'mei_iss_cents' => 500,
            'mei_annual_limit_cents' => 8100000, // a confirmar: limite anual do MEI em 2026
            'limit_alert_percent' => 80,
            'das_due_day' => 20,
        ],
    ],

    // Atividade do MEI: define se a DAS soma ICMS, ISS ou os dois.
    'mei_activities' => [
        'commerce' => 'Comércio ou indústria',
        'services' => 'Serviços',
        'both' => 'Comércio e serviços',
    ],
];
