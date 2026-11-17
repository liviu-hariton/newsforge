<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Contracts;

/** The newsroom's text-and-data-mining reservation (W3C TDMRep), for page meta tags. */
interface TdmPolicy
{
    public function reserved(): bool;

    public function policyUrl(): ?string;
}
