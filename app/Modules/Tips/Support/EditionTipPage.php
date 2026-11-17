<?php

declare(strict_types=1);

namespace App\Modules\Tips\Support;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Tips\Contracts\TipPage;

final readonly class EditionTipPage implements TipPage
{
    public function __construct(private Editions $editions) {}

    public function url(string $locale): string
    {
        return url($this->editions->prefix($locale).'/'.($locale === 'ro' ? 'ponturi' : 'tips'));
    }
}
