<?php

declare(strict_types=1);

namespace App\Modules\Platform\Dashboard;

use App\Models\User;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Data\DashboardAlert;
use App\Modules\Platform\Data\DashboardContent;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\DashboardTile;
use Closure;
use Throwable;

final class DashboardRegistry implements Dashboard
{
    /** @var array<string, array{0: Closure(User): (DashboardTile|null), 1: int}> */
    private array $tiles = [];

    /** @var array<string, Closure(User): list<DashboardAlert>> */
    private array $alerts = [];

    /** @var array<string, array{0: Closure(User): (DashboardPanel|null), 1: int}> */
    private array $panels = [];

    public function addTile(string $key, Closure $tile, int $order = 50): void
    {
        $this->tiles[$key] = [$tile, $order];
    }

    public function addAlerts(string $key, Closure $alerts): void
    {
        $this->alerts[$key] = $alerts;
    }

    public function addPanel(string $key, Closure $panel, int $order = 50): void
    {
        $this->panels[$key] = [$panel, $order];
    }

    public function for(User $user): DashboardContent
    {
        $alerts = [];

        foreach ($this->alerts as $source) {
            $alerts = [...$alerts, ...$this->safely(static fn (): array => $source($user), [])];
        }

        // Most urgent first; a module's own order is kept within a tone.
        $rank = [DashboardAlert::DANGER => 0, DashboardAlert::WARNING => 1, DashboardAlert::INFO => 2];
        usort($alerts, static fn (DashboardAlert $a, DashboardAlert $b): int => ($rank[$a->tone] ?? 3) <=> ($rank[$b->tone] ?? 3));

        return new DashboardContent(
            array_values(array_filter($this->ordered($this->tiles, $user), static fn (mixed $tile): bool => $tile instanceof DashboardTile)),
            $alerts,
            array_values(array_filter($this->ordered($this->panels, $user), static fn (mixed $panel): bool => $panel instanceof DashboardPanel)),
        );
    }

    /**
     * @template T of object
     *
     * @param  array<string, array{0: Closure(User): (T|null), 1: int}>  $sources
     * @return list<T|null>
     */
    private function ordered(array $sources, User $user): array
    {
        uasort($sources, static fn (array $a, array $b): int => $a[1] <=> $b[1]);

        return array_values(array_map(fn (array $source): ?object => $this->safely(static fn (): ?object => $source[0]($user), null), $sources));
    }

    /**
     * One broken figure never takes the dashboard down: it is reported and left out.
     *
     * @template T
     *
     * @param  Closure(): T  $read
     * @param  T  $fallback
     * @return T
     */
    private function safely(Closure $read, mixed $fallback): mixed
    {
        try {
            return $read();
        } catch (Throwable $throwable) {
            report($throwable);

            return $fallback;
        }
    }
}
