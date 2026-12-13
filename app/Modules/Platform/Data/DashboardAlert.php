<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** Something on the dashboard that needs someone now: what, why, and where to act. */
final readonly class DashboardAlert
{
    public const string DANGER = 'danger';

    public const string WARNING = 'warning';

    public const string INFO = 'info';

    public function __construct(
        public string $tone,
        public string $title,
        public ?string $text = null,
        public ?string $url = null,
        public ?string $action = null,
    ) {}
}
