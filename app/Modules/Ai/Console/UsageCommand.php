<?php

declare(strict_types=1);

namespace App\Modules\Ai\Console;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Ai\Assistant\GatedAssistant;
use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Models\AiCall;
use App\Modules\Ai\Settings\AiSettings;
use App\Modules\Ai\Support\Micros;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Hourly (PLAN › Scheduler: total AI usage per feature and check budgets): a feature past 80% of its monthly budget
 * is told once a month to those who set up AI; the call log is kept 13 months, then cleared.
 */
#[Description('Check the AI features against their monthly budgets and clear the old call log')]
#[Signature('ai:usage')]
final class UsageCommand extends Command
{
    public const float WARN_AT = 0.8;

    public const int KEEP_MONTHS = 13;

    public function handle(AiSettings $settings, AiFeatures $features, GatedAssistant $assistant, StaffNotifier $notifier): int
    {
        $month = CarbonImmutable::now()->startOfMonth();

        foreach ($features->all() as $key => $feature) {
            $config = $settings->features[$key] ?? [];
            $budget = is_array($config) && is_int($config['monthly_budget'] ?? null) ? $config['monthly_budget'] : null;

            if ($budget === null || $budget === 0) {
                continue;
            }

            $spent = $assistant->spent($key, $month);

            if ($spent < $budget * self::WARN_AT || ! Cache::add('ai-budget-warned:'.$key.':'.$month->format('Y-m'), true, $month->addMonth())) {
                continue;
            }

            $people = array_values(array_map(intval(...), array_filter(User::permission(Permission::AiManage->value)->pluck('id')->all(), is_numeric(...))));
            $notifier->notify($people, AlertType::AiBudget, $feature->label(...), static fn (): string => (string) __('ai.admin.budget_alert', [
                'spent' => Micros::format($spent, $settings->currency), 'budget' => Micros::format($budget, $settings->currency),
            ]), route('admin.ai.features.edit', $key));
            $this->line($key.': '.$spent.' / '.$budget);
        }

        $cleared = AiCall::query()->where('created_at', '<', CarbonImmutable::now()->subMonths(self::KEEP_MONTHS))->delete();
        $this->info('Cleared '.(is_int($cleared) ? $cleared : 0).' old AI call(s).');

        return self::SUCCESS;
    }
}
