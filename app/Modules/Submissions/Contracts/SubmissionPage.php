<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Contracts;

/** Where an edition's "send us photos" page lives, for the footer; null when it is switched off or readers have no accounts. */
interface SubmissionPage
{
    public function url(string $locale): ?string;
}
