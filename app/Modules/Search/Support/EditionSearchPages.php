<?php

declare(strict_types=1);

namespace App\Modules\Search\Support;

use App\Modules\Platform\Contracts\Editions;
use App\Modules\Search\Contracts\SearchPages;

final readonly class EditionSearchPages implements SearchPages
{
    /** The path word per language; both words answer in every edition. */
    public const array WORDS = ['ro' => 'cautare'];

    public function __construct(private Editions $editions) {}

    public function url(string $locale, string $query = ''): string
    {
        $url = url($this->editions->prefix($locale).'/'.(self::WORDS[$locale] ?? 'search'));

        return $query === '' ? $url : $url.'?q='.rawurlencode($query);
    }
}
