<?php

declare(strict_types=1);

namespace App\Modules\Push\Contracts;

/** Browser alerts to readers, for other modules: the breaking-news banner sends one. */
interface BrowserAlerts
{
    /** Whether a Push service is on, so the desk can be offered to send one. */
    public function available(): bool;

    /** How many browsers would get a breaking-news alert in this edition. */
    public function breakingAudience(string $locale): int;

    /** Queues a breaking-news alert to every browser in the edition that asked for them. */
    public function breaking(string $locale, string $title, ?string $url): void;
}
