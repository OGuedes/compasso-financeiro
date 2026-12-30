<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

use App\Core\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Em produção a API só é alcançada pelo Caddy/nginx da rede interna do Docker:
        // confia nos cabeçalhos X-Forwarded-* para ver o IP real (limites e registro de acessos).
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'ensure.2fa' => \App\Http\Middleware\EnsureTwoFactor::class,
            '2fa.pending' => \App\Http\Middleware\EnsurePendingTwoFactor::class,
            'ensure.admin' => \App\Http\Middleware\EnsureAdmin::class,
            'account.standing' => \App\Http\Middleware\EnsureAccountStanding::class,
            'profile.pj' => \App\Http\Middleware\EnsurePjProfile::class,
            'active.profile' => \App\Http\Middleware\SetActiveProfile::class,
            'log.access' => \App\Http\Middleware\LogAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpException $e, Request $request) {
            return response()->json([
                'error' => ['message' => $e->getMessage(), 'fields' => $e->errors],
            ], $e->status);
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'error' => ['message' => 'Dados inválidos.', 'fields' => $e->validator->errors()],
            ], 422);
        });

        // findOrFail fora do perfil ativo cai aqui: 404 sem dizer se o registro existe em outro perfil.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['error' => ['message' => 'Registro não encontrado.']], 404);
            }
        });
    })->create();
