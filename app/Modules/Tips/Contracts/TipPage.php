<?php

declare(strict_types=1);

namespace App\Modules\Tips\Contracts;

/** Where an edition's tip page lives ("/ponturi", "/en/tips"), for the footer; null when tips are switched off. */
interface TipPage
{
    public function url(string $locale): ?string;
}
