<?php

declare(strict_types=1);

namespace App\Modules\Ai\Support;

use App\Modules\Ai\Contracts\Glossary;
use App\Modules\Ai\Settings\AiSettings;

final readonly class SettingsGlossary implements Glossary
{
    public function __construct(private AiSettings $settings) {}

    public function text(): string
    {
        return $this->settings->glossary;
    }
}
