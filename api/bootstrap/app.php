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
        $middleware->prependToGroup('api', [
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ]);

        $middleware->alias([
            'ensure.2fa' => \App\Http\Middleware\EnsureTwoFactor::class,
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
    })->create();
