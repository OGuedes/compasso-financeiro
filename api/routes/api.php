<?php

use App\Http\Controllers\Attachment\AttachmentController;
use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminUserDataController;
use App\Http\Controllers\Auth\DeviceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\Category\CategoryController;
use App\Http\Controllers\Debt\DebtController;
use App\Http\Controllers\Expense\ExpenseController;
use App\Http\Controllers\Income\IncomeController;
use App\Http\Controllers\Ir\IrAssetController;
use App\Http\Controllers\Ir\IrDeductibleController;
use App\Http\Controllers\Pj\DasController;
use App\Http\Controllers\Onboarding\OnboardingController;
use App\Http\Controllers\Import\StatementImportController;
use App\Http\Controllers\Purchase\PurchaseController;
use App\Http\Controllers\Profile\ProfileController;
use App\Http\Controllers\SavingsGoal\SavingsGoalController;
use App\Http\Controllers\Summary\SummaryController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));

    // Arquivo do comprovante: sem login, autorizado só pela assinatura (15 min)
    Route::get('/attachments/{attachment}/file', [AttachmentController::class, 'file'])
        ->middleware('signed')->name('attachments.file');

    // Autenticação (sem autenticação prévia)
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::post('/logout', [LogoutController::class, 'destroy'])->middleware('auth:sanctum');

    // Verificação de e-mail
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify']);

    // 2FA
    Route::middleware(['auth:sanctum', '2fa.pending', 'throttle:two-factor'])->prefix('2fa')->group(function () {
        Route::post('/setup', [TwoFactorController::class, 'setup']);
        Route::post('/verify', [TwoFactorController::class, 'verify']);
        Route::post('/recovery', [TwoFactorController::class, 'recovery']);
    });

    // Usuário master (D27): login com GitHub/Google + 2FA; painel sem dados financeiros.
    Route::prefix('admin')->group(function () {
        Route::get('/auth/{provider}/redirect', [AdminAuthController::class, 'redirect'])->middleware('throttle:admin-auth');
        Route::get('/auth/{provider}/callback', [AdminAuthController::class, 'callback'])->middleware('throttle:admin-auth');
        Route::post('/auth/exchange', [AdminAuthController::class, 'exchange'])->middleware('throttle:admin-auth');

        Route::middleware(['auth:sanctum', 'ensure.2fa', 'ensure.admin', 'throttle:admin'])->group(function () {
            Route::get('/overview', [AdminController::class, 'overview']);
            Route::get('/users', [AdminController::class, 'users']);
            Route::get('/fiscal', [AdminController::class, 'fiscalIndex']);
            Route::put('/fiscal/{year}', [AdminController::class, 'fiscalUpdate'])->whereNumber('year');
            Route::post('/fiscal/{year}/confirm', [AdminController::class, 'fiscalConfirm'])->whereNumber('year');
            Route::get('/audit', [AdminController::class, 'audit']);
            Route::post('/users/{user}/block', [AdminController::class, 'block']);
            Route::post('/users/{user}/unblock', [AdminController::class, 'unblock']);
            Route::post('/users/{user}/reset-2fa', [AdminController::class, 'resetTwoFactor']);
            Route::post('/users/{user}/revoke-sessions', [AdminController::class, 'revokeSessions']);
            Route::get('/users/{user}', [AdminUserDataController::class, 'show']);
            Route::post('/users/{user}/profiles/{profile}/view', [AdminUserDataController::class, 'view']);
        });
    });

    // Aparelhos confiáveis (T-008)
    Route::middleware(['auth:sanctum', 'ensure.2fa'])->group(function () {
        Route::get('/devices', [DeviceController::class, 'index']);
        Route::delete('/devices', [DeviceController::class, 'destroyAll']);
    });

    // Usuário autenticado (exige 2FA completado)
    Route::get('/me', function (Request $request) {
        return response()->json([
            'user' => $request->user()->only('id', 'name', 'email', 'two_factor_enabled'),
        ]);
    })->middleware(['auth:sanctum', 'ensure.2fa']);

    // Conta e LGPD (T-101): funciona mesmo com termos pendentes ou exclusão pedida.
    // Limites com nome (AppServiceProvider): cada um com o próprio contador.
    Route::middleware(['auth:sanctum', 'ensure.2fa'])->prefix('account')->group(function () {
        Route::get('/', [AccountController::class, 'show'])->middleware('throttle:account');
        Route::post('/terms/accept', [AccountController::class, 'acceptTerms'])->middleware('throttle:account');
        Route::post('/export', [AccountController::class, 'export'])->middleware('throttle:account-sensitive');
        Route::post('/delete', [AccountController::class, 'requestDeletion'])->middleware('throttle:account-sensitive');
        Route::post('/cancel-deletion', [AccountController::class, 'cancelDeletion'])->middleware('throttle:account');
    });

    // Perfis (PF/PJ) com isolamento por perfil ativo
    Route::middleware(['auth:sanctum', 'ensure.2fa', 'account.standing', 'throttle:api', 'active.profile', 'log.access'])->group(function () {
        Route::get('/profiles', [ProfileController::class, 'index']);
        Route::post('/profiles', [ProfileController::class, 'store']);
        Route::get('/profiles/{profile}', [ProfileController::class, 'show']);
        Route::patch('/profiles/{profile}', [ProfileController::class, 'update']);
        Route::delete('/profiles/{profile}', [ProfileController::class, 'destroy']);
        Route::post('/profiles/{profile}/switch', [ProfileController::class, 'switch']);

        // Funções financeiras migradas do Compasso antigo (escopo por perfil ativo)
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);

        Route::post('/incomes', [IncomeController::class, 'store']);
        Route::get('/incomes', [IncomeController::class, 'index']);

        Route::post('/expenses', [ExpenseController::class, 'store']);
        Route::get('/expenses', [ExpenseController::class, 'index']);
        Route::put('/expenses/{id}', [ExpenseController::class, 'update']);
        Route::patch('/expenses/{id}/pay', [ExpenseController::class, 'pay']);
        Route::delete('/expenses/{id}', [ExpenseController::class, 'destroy']);
        Route::post('/expenses/copy', [ExpenseController::class, 'copy']);
        Route::get('/expenses/alerts', [ExpenseController::class, 'alerts']);

        Route::post('/purchases', [PurchaseController::class, 'store']);
        Route::get('/purchases', [PurchaseController::class, 'index']);
        Route::put('/purchases/{id}', [PurchaseController::class, 'update']);
        Route::delete('/purchases/{id}', [PurchaseController::class, 'destroy']);

        Route::get('/savings-goal', [SavingsGoalController::class, 'show']);
        Route::put('/savings-goal', [SavingsGoalController::class, 'update']);

        Route::get('/summary', [SummaryController::class, 'show']);
        Route::get('/alerts', [ExpenseController::class, 'alerts']);

        Route::post('/attachments', [AttachmentController::class, 'store']);
        Route::get('/attachments/{id}/download', [AttachmentController::class, 'download']);

        // Importação manual de extrato (OFX/CSV), sem integração paga (D24)
        Route::post('/imports/preview', [StatementImportController::class, 'preview']);
        Route::post('/imports', [StatementImportController::class, 'store']);

        // Primeiro acesso e ferramentas do perfil ativo
        Route::get('/onboarding', [OnboardingController::class, 'show']);
        Route::put('/onboarding/tools', [OnboardingController::class, 'update']);

        // IR: bens e dedutíveis no formato da declaração
        Route::get('/ir/types', [IrAssetController::class, 'types']);
        Route::get('/ir/assets', [IrAssetController::class, 'index']);
        Route::post('/ir/assets', [IrAssetController::class, 'store']);
        Route::get('/ir/assets/{id}', [IrAssetController::class, 'show'])->whereNumber('id');
        Route::put('/ir/assets/{id}', [IrAssetController::class, 'update'])->whereNumber('id');
        Route::delete('/ir/assets/{id}', [IrAssetController::class, 'destroy'])->whereNumber('id');
        Route::get('/ir/deductibles', [IrDeductibleController::class, 'index']);
        Route::post('/ir/deductibles', [IrDeductibleController::class, 'store']);
        Route::get('/ir/deductibles/{id}', [IrDeductibleController::class, 'show'])->whereNumber('id');
        Route::put('/ir/deductibles/{id}', [IrDeductibleController::class, 'update'])->whereNumber('id');
        Route::delete('/ir/deductibles/{id}', [IrDeductibleController::class, 'destroy'])->whereNumber('id');

        // PJ (MEI): faturamento, DAS e limite anual
        Route::middleware('profile.pj')->prefix('pj')->group(function () {
            Route::get('/das', [DasController::class, 'index']);
            Route::put('/activity', [DasController::class, 'activity']);
            Route::post('/revenue', [DasController::class, 'storeRevenue']);
            Route::patch('/das/{id}/pay', [DasController::class, 'pay'])->whereNumber('id');
            Route::patch('/das/{id}/unpay', [DasController::class, 'unpay'])->whereNumber('id');
        });

        Route::get('/debts', [DebtController::class, 'index']);
        Route::post('/debts', [DebtController::class, 'store']);
        Route::put('/debts/{id}', [DebtController::class, 'update']);
        Route::patch('/debts/{id}/pay-installment', [DebtController::class, 'payInstallment']);
        Route::delete('/debts/{id}', [DebtController::class, 'destroy']);
    });
});
