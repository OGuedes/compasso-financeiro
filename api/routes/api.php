<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Profile\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));

    // Autenticação (sem autenticação prévia)
    Route::post('/register', [RegisterController::class, 'store']);
    Route::post('/login', [LoginController::class, 'store']);
    Route::post('/logout', [LogoutController::class, 'destroy'])->middleware('auth:sanctum');

    // Verificação de e-mail
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify']);

    // 2FA
    Route::post('/2fa/setup', [TwoFactorController::class, 'setup'])
        ->middleware(['auth:sanctum', 'ensure.2fa']);
    Route::post('/2fa/verify', [TwoFactorController::class, 'verify']);
    Route::post('/2fa/recovery', [TwoFactorController::class, 'recovery']);

    // Usuário autenticado (exige 2FA completado)
    Route::get('/me', function (Request $request) {
        return response()->json([
            'user' => $request->user()->only('id', 'name', 'email', 'two_factor_enabled'),
        ]);
    })->middleware(['auth:sanctum', 'ensure.2fa']);

    // Perfis (PF/PJ) com isolamento por perfil ativo
    Route::middleware(['auth:sanctum', 'active.profile', 'ensure.2fa', 'log.access'])->group(function () {
        Route::get('/profiles', [ProfileController::class, 'index']);
        Route::post('/profiles', [ProfileController::class, 'store']);
        Route::get('/profiles/{profile}', [ProfileController::class, 'show']);
        Route::patch('/profiles/{profile}', [ProfileController::class, 'update']);
        Route::delete('/profiles/{profile}', [ProfileController::class, 'destroy']);
        Route::post('/profiles/{profile}/switch', [ProfileController::class, 'switch']);
    });
});
