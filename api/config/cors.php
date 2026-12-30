<?php

/*
| CORS (spec 11, seção 9): só a origem do site. Em produção site e API ficam no mesmo
| domínio e o CORS nem entra em jogo; em dev o Vite (5173) chama a API (8000).
*/
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_filter([rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/')])),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => ['Content-Disposition'],
    'max_age' => 3600,
    'supports_credentials' => false,
];
