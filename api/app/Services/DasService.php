<?php

namespace App\Services;

use App\Core\HttpException;
use App\Models\DasReturn;
use App\Models\FiscalConfig;
use App\Models\MonthlyRevenue;
use App\Models\Profile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * DAS do MEI (decisão do dono em 2026-12-30): valor fixo por mês =
 * salário mínimo × % INSS + ICMS (comércio) e/ou ISS (serviços), lidos de fiscal_config do ano.
 * O faturamento não entra na DAS; serve para o alerta do limite anual.
 * Vencimento: dia das_due_day do mês seguinte; sábado/domingo passam para segunda (feriados fora).
 */
final class DasService
{
    public function __construct(private readonly AttachmentService $attachments) {}

    public function profile(): Profile
    {
        return Profile::findOrFail(app('current_profile_id'));
    }

    public function setActivity(string $activity): array
    {
        $profile = $this->profile();
        $profile->forceFill(['mei_activity' => $activity])->save();

        // Recalcula as guias ainda não pagas com a nova atividade.
        DasReturn::where('status', DasReturn::PENDING)->get()->each(function (DasReturn $das) use ($profile) {
            $das->update(['estimated_das_cents' => $this->estimate($profile, $das->month_reference)['total_cents']]);
        });

        return ['mei_activity' => $activity];
    }

    public function saveRevenue(string $month, int $revenueCents): array
    {
        $profile = $this->profile();
        if (! $profile->mei_activity) {
            throw new HttpException(422, 'Informe a atividade do MEI antes de lançar o faturamento.', ['mei_activity' => ['Informe a atividade do MEI.']]);
        }
        $estimate = $this->estimate($profile, $month);

        return DB::transaction(function () use ($month, $revenueCents, $estimate) {
            $revenue = MonthlyRevenue::updateOrCreate(['month_reference' => $month], ['revenue_cents' => $revenueCents]);
            $das = DasReturn::firstOrNew(['month_reference' => $month]);
            if ($das->status !== DasReturn::PAID) {
                // Guia já paga mantém o valor da época.
                $das->fill(['estimated_das_cents' => $estimate['total_cents'], 'status' => DasReturn::PENDING])->save();
            }

            return ['revenue' => $revenue->only('month_reference', 'revenue_cents'), 'das' => $this->presentDas($das->load('attachments'))];
        });
    }

    public function overview(int $year): array
    {
        $profile = $this->profile();
        $config = $this->config($year);

        $revenues = MonthlyRevenue::where('month_reference', 'like', "{$year}-%")->pluck('revenue_cents', 'month_reference');
        $das = DasReturn::with('attachments')->where('month_reference', 'like', "{$year}-%")->get()->keyBy('month_reference');

        $months = collect($revenues->keys())->merge($das->keys())->unique()->sortDesc()->values()
            ->map(fn (string $month) => [
                'month_reference' => $month,
                'revenue_cents' => (int) ($revenues[$month] ?? 0),
                'das' => isset($das[$month]) ? $this->presentDas($das[$month]) : null,
            ]);

        $accumulated = (int) $revenues->sum();
        $limit = $config->mei_annual_limit_cents;
        $percent = $limit > 0 ? floor($accumulated * 1000 / $limit) / 10 : 0; // nunca arredonda para cima

        return [
            'year' => $year,
            'mei_activity' => $profile->mei_activity,
            'activities' => config('fiscal.mei_activities'),
            'monthly_estimate' => $profile->mei_activity ? $this->estimate($profile, sprintf('%d-01', $year)) : null,
            'limit' => [
                'annual_limit_cents' => $limit,
                'accumulated_cents' => $accumulated,
                'remaining_cents' => max(0, $limit - $accumulated),
                'used_percent' => $percent,
                'alert_percent' => $config->limit_alert_percent,
                // Compara em inteiros: 79,99% não pode virar 80% pelo arredondamento.
                'alert' => $accumulated * 100 >= $limit * $config->limit_alert_percent,
                'exceeded' => $accumulated > $limit,
            ],
            'months' => $months,
            'values_to_confirm' => $config->confirmed_at === null || $config->fallback_for !== null,
            'fiscal' => [
                'year_used' => $config->year,
                'confirmed' => $config->confirmed_at !== null,
                'notice' => $config->fallback_for
                    ? "Os valores de {$year} ainda não foram publicados no app. Usamos os de {$config->year} até a atualização; confira com a Receita."
                    : ($config->confirmed_at ? null : "Valores de {$year} a confirmar com a Receita."),
            ],
        ];
    }

    public function pay(int $id, ?int $attachmentId): array
    {
        return DB::transaction(function () use ($id, $attachmentId) {
            $das = DasReturn::findOrFail($id);
            $das->update(['status' => DasReturn::PAID, 'paid_at' => now()]);
            $this->attachments->linkTo($das, $attachmentId);

            return $this->presentDas($das->load('attachments'));
        });
    }

    public function unpay(int $id): array
    {
        $das = DasReturn::findOrFail($id);
        $das->update([
            'status' => DasReturn::PENDING, 'paid_at' => null,
            'estimated_das_cents' => $this->estimate($this->profile(), $das->month_reference)['total_cents'],
        ]);

        return $this->presentDas($das->load('attachments'));
    }

    /** @return array{inss_cents:int, icms_cents:int, iss_cents:int, total_cents:int} */
    public function estimate(Profile $profile, string $month): array
    {
        $config = $this->config((int) substr($month, 0, 4));
        $basisPoints = (int) round(((float) $config->mei_inss_percent) * 100); // "5.00" → 500
        $inss = intdiv($config->minimum_wage_cents * $basisPoints + 5000, 10000);
        $icms = in_array($profile->mei_activity, ['commerce', 'both'], true) ? $config->mei_icms_cents : 0;
        $iss = in_array($profile->mei_activity, ['services', 'both'], true) ? $config->mei_iss_cents : 0;

        return ['inss_cents' => $inss, 'icms_cents' => $icms, 'iss_cents' => $iss, 'total_cents' => $inss + $icms + $iss];
    }

    public function dueDate(string $month): string
    {
        $config = $this->config((int) substr($month, 0, 4));
        $next = CarbonImmutable::createFromFormat('!Y-m', $month)->addMonthNoOverflow();
        $due = $next->setDay(min($config->das_due_day, $next->daysInMonth));
        while ($due->isWeekend()) {
            $due = $due->addDay();
        }

        return $due->format('Y-m-d');
    }

    private function config(int $year): FiscalConfig
    {
        $config = FiscalConfig::forYear($year);
        if (! $config) {
            report(new \RuntimeException("fiscal_config vazia: rode o FiscalConfigSeeder."));
            throw new HttpException(503, 'Os valores fiscais ainda não foram configurados.');
        }
        if ($config->fallback_for) {
            report(new \RuntimeException("fiscal_config sem {$year}: usando {$config->year} até alguém cadastrar e confirmar."));
        }

        return $config;
    }

    private function presentDas(DasReturn $das): array
    {
        $dueDate = $this->dueDate($das->month_reference);

        return [
            'id' => $das->id,
            'month_reference' => $das->month_reference,
            'estimated_das_cents' => $das->estimated_das_cents,
            'status' => $das->status,
            'paid_at' => $das->paid_at?->toIso8601String(),
            'due_date' => $dueDate,
            'overdue' => $das->status === DasReturn::PENDING && $dueDate < now()->format('Y-m-d'),
            'attachments' => $das->attachments->values(),
        ];
    }
}
