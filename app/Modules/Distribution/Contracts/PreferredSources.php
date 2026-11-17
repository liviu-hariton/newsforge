<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Contracts;

/**
 * Google's Preferred Sources button (PLAN › Distribution): the address that
 * lets a reader add the site as a preferred source, or null when the
 * newsroom switched it off.
 */
interface PreferredSources
{
    public function url(): ?string;
}
