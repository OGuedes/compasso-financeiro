<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\DasReturn;
use App\Models\Debt;
use App\Models\Expense;
use App\Models\ImportedTransaction;
use App\Models\Income;
use App\Models\IrAsset;
use App\Models\IrDeductible;
use App\Models\IrIncomeSource;
use App\Models\MonthlyRevenue;
use App\Models\Profile;
use App\Models\ProfileTool;
use App\Models\Purchase;
use App\Models\SavingsGoal;
use App\Models\TermsAcceptance;
use App\Models\User;

/** Todos os dados da pessoa em JSON (LGPD, art. 18 — portabilidade). Campos criptografados saem legíveis. */
final class AccountExportService
{
    /** Tabelas por perfil. Ao criar uma tabela nova com profile_id, inclua aqui (há teste que confere). */
    public const PROFILE_MODELS = [
        'ferramentas' => ProfileTool::class,
        'categorias' => Category::class,
        'rendas' => Income::class,
        'gastos_fixos' => Expense::class,
        'compras' => Purchase::class,
        'metas_de_economia' => SavingsGoal::class,
        'dividas' => Debt::class,
        'comprovantes' => Attachment::class,
        'ir_bens' => IrAsset::class,
        'ir_dedutiveis' => IrDeductible::class,
        'ir_fontes_pagadoras' => IrIncomeSource::class,
        'faturamento_mensal' => MonthlyRevenue::class,
        'das' => DasReturn::class,
        'extratos_importados' => ImportedTransaction::class,
    ];

    public function build(User $user): array
    {
        $profiles = Profile::withoutGlobalScopes()->where('user_id', $user->id)->orderBy('id')->get();

        return [
            'gerado_em' => now()->toIso8601String(),
            'formato' => 'Compasso, exportação de dados pessoais (JSON)',
            'conta' => [
                'id' => $user->id,
                'nome' => $user->name,
                'email' => $user->email,
                'email_verificado_em' => $user->email_verified_at?->toIso8601String(),
                'finalidade' => $user->purpose,
                '2fa_ligado' => (bool) $user->two_factor_enabled,
                'criada_em' => $user->created_at?->toIso8601String(),
            ],
            'aceites_dos_termos' => TermsAcceptance::where('user_id', $user->id)->orderBy('id')->get(['version', 'accepted_at', 'ip'])->toArray(),
            'aparelhos_confiaveis' => $user->devices()->get(['name', 'last_used_at', 'expires_at', 'created_at'])->toArray(),
            'perfis' => $profiles->map(fn (Profile $p) => [
                'perfil' => $p->makeHidden([])->toArray(),
                'dados' => collect(self::PROFILE_MODELS)->map(
                    fn (string $model) => $model::withoutGlobalScopes()->where('profile_id', $p->id)->orderBy('id')->get()->toArray()
                )->all(),
            ])->all(),
            'registro_de_acessos' => AccessLog::where('user_id', $user->id)->orderBy('id')
                ->get(['profile_id', 'action', 'resource_type', 'resource_id', 'ip', 'user_agent', 'created_at'])->toArray(),
            'observacao' => 'Os arquivos dos comprovantes não vão neste JSON; baixe-os pelo app enquanto a conta existir.',
        ];
    }
}
