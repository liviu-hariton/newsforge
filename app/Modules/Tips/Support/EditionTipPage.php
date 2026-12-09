<?php

declare(strict_types=1);

namespace App\Modules\Tips\Support;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Tips\Contracts\TipPage;
use App\Modules\Tips\Settings\TipSettings;

final readonly class EditionTipPage implements TipPage
{
    public function __construct(private Editions $editions, private TipSettings $settings) {}

    public function url(string $locale): ?string
    {
        if (! $this->settings->enabled) {
            return null;
        }

        return url($this->editions->prefix($locale).'/'.($locale === 'ro' ? 'ponturi' : 'tips'));
    }
}
