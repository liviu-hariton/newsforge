<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Seo;

use App\Modules\Distribution\Contracts\PreferredSources;
use App\Modules\Distribution\Settings\DistributionSettings;

final readonly class GooglePreferredSources implements PreferredSources
{
    public function __construct(private DistributionSettings $settings) {}

    public function url(): ?string
    {
        $host = parse_url(url('/'), PHP_URL_HOST);

        return $this->settings->preferred_sources && is_string($host) ? 'https://www.google.com/preferences/source?q='.rawurlencode($host) : null;
    }
}
