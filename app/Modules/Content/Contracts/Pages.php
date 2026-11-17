<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

/** Standing pages for the site chrome and structured data. */
interface Pages
{
    /**
     * Published pages with a trust role, in the edition: role => [title, url].
     *
     * @return array<string, array{title: string, url: string}>
     */
    public function trustLinks(?string $locale = null): array;
}
