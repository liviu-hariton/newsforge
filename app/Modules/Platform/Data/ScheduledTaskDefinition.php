<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * A built-in recurring task, declared by the module that owns it. The default
 * schedule lives here; the admin may change it (a database row then records
 * the difference) and reset it back.
 */
final readonly class ScheduledTaskDefinition
{
    /**
     * @param  string  $key  unique name, also the name its runs are recorded under, e.g. "orders:release-reservations"
     * @param  string  $command  the Artisan command line, without "php artisan"
     * @param  string  $cron  default five-field cron expression, on the newsroom's clock
     * @param  string  $group  translation key of the area it belongs to, e.g. "orders.scheduler.group"
     * @param  string  $label  translation key of its name
     * @param  string  $help  translation key of what it does and why it runs when it does
     */
    public function __construct(
        public string $key,
        public string $command,
        public string $cron,
        public string $group,
        public string $label,
        public string $help,
    ) {}
}
