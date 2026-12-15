<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Support;

use App\Modules\Engagement\Contracts\QuestionPage;
use App\Modules\Engagement\Settings\QuestionSettings;
use App\Modules\Platform\Contracts\Editions;

final readonly class QuestionPageUrl implements QuestionPage
{
    public function __construct(private QuestionSettings $settings, private Editions $editions) {}

    public function url(string $locale): ?string
    {
        if (! $this->settings->enabled) {
            return null;
        }

        return url($this->editions->prefix($locale).'/'.($locale === 'ro' ? 'intrebari' : 'questions'));
    }
}
