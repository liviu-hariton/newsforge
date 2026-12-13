<?php

declare(strict_types=1);

namespace App\Modules\Planning\Dashboard;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Planning\Support\Board;
use App\Modules\Platform\Data\DailySeries;
use App\Modules\Platform\Data\DashboardPanel;
use App\Support\Text;

/**
 * The day's budget on the dashboard: the board's counts, and what is still
 * to come in due order, the person's own assignments marked.
 */
final readonly class PlanningDashboard
{
    private const int LIMIT = 6;

    public function __construct(private Board $board) {}

    public function today(User $user): ?DashboardPanel
    {
        if (! $user->can(Permission::PlanningView->value)) {
            return null;
        }

        $day = $this->board->day(DailySeries::today(), null);
        $open = [];

        foreach (['filed', 'progress', 'assigned'] as $column) {
            foreach ($day['columns'][$column] as $card) {
                $open[] = ['card' => $card, 'column' => $column];
            }
        }

        if ($open === [] && $day['counts']['published'] === 0) {
            return null;
        }

        // Due first; undated last, as on the board.
        usort($open, static fn (array $a, array $b): int => [$a['card']['item']->due_at === null, $a['card']['item']->due_at?->getTimestamp() ?? 0] <=> [$b['card']['item']->due_at === null, $b['card']['item']->due_at?->getTimestamp() ?? 0]);

        return new DashboardPanel(
            Text::t('planning.dashboard.today'),
            'planning.dashboard.today',
            ['counts' => $day['counts'], 'open' => array_slice($open, 0, self::LIMIT), 'more' => max(0, count($open) - self::LIMIT), 'userId' => $user->id],
            DashboardPanel::MAIN,
            route('admin.planning.board'),
            Text::t('planning.dashboard.board'),
        );
    }
}
