<?php

/*
| Usuário master (D26/D27). A lista vem do .env para não pôr dados pessoais no repositório.
| Google: e-mails verificados. GitHub: nomes de usuário (login).
*/
$list = fn (?string $v) => array_values(array_filter(array_map(fn ($x) => strtolower(trim($x)), explode(',', (string) $v))));

return [
    'emails' => $list(env('ADMIN_EMAILS')),
    'github_users' => $list(env('ADMIN_GITHUB_USERS')),
    'frontend_url' => rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/'),
    'providers' => ['github', 'google'],
    'token_hours' => 8, // sessão do master expira em 8 horas
];
