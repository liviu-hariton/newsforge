<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Contracts;

/** Where an edition's question page lives ("/intrebari", "/en/questions"), for the footer; null when it is switched off. */
interface QuestionPage
{
    public function url(string $locale): ?string;
}
