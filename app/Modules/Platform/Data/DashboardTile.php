<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * One figure on the dashboard: a value, one line about it and, optionally,
 * its last values as small bars (oldest first, the current one last).
 */
final readonly class DashboardTile
{
    public const string NEUTRAL = 'neutral';

    public const string SUCCESS = 'success';

    public const string WARNING = 'warning';

    public const string DANGER = 'danger';

    /**
     * @param  list<int>  $series
     * @param  string|null  $seriesLabel  what the bars are, for screen readers ("Last 12 days")
     */
    public function __construct(
        public string $label,
        public string $value,
        public ?string $detail = null,
        public string $tone = self::NEUTRAL,
        public array $series = [],
        public ?string $seriesLabel = null,
        public ?string $url = null,
    ) {}

    /**
     * Bar heights in percent of the largest value; at least a sliver, so a zero still shows.
     *
     * @return list<int>
     */
    public function bars(): array
    {
        $max = max([1, ...$this->series]);

        return array_map(static fn (int $value): int => max(4, (int) round($value / $max * 100)), $this->series);
    }
}
