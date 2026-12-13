<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** What one person's dashboard shows, in order. */
final readonly class DashboardContent
{
    /**
     * @param  list<DashboardTile>  $tiles
     * @param  list<DashboardAlert>  $alerts
     * @param  list<DashboardPanel>  $panels
     */
    public function __construct(
        public array $tiles,
        public array $alerts,
        public array $panels,
    ) {}

    /** @return list<DashboardPanel> */
    public function column(string $column): array
    {
        return array_values(array_filter($this->panels, static fn (DashboardPanel $panel): bool => $panel->column === $column));
    }

    public function isEmpty(): bool
    {
        return $this->tiles === [] && $this->alerts === [] && $this->panels === [];
    }
}
