<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Seo;

use App\Modules\Distribution\Contracts\TdmPolicy;
use App\Modules\Distribution\Settings\DistributionSettings;

final readonly class SettingsTdmPolicy implements TdmPolicy
{
    public function __construct(private DistributionSettings $settings) {}

    public function reserved(): bool
    {
        return $this->settings->tdmReserved();
    }

    public function policyUrl(): ?string
    {
        return $this->settings->tdmReserved() ? $this->settings->tdm_policy_url : null;
    }
}
