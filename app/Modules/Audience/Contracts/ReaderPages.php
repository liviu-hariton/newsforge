<?php

declare(strict_types=1);

namespace App\Modules\Audience\Contracts;

/**
 * Where a reader's pages live in an edition: "/cont/intrare",
 * "/en/account/sign-in". Never indexed.
 */
interface ReaderPages
{
    /** @param string $page account (the overview), login, register, forgot, reset, link, verify, saved, following, history, preferences, data, logout, social */
    public function url(string $page, string $locale, string $tail = ''): string;
}
