<?php

declare(strict_types=1);

namespace App\Modules\Search\Contracts;

/** Where an edition's search page lives ("/cautare", "/en/search"). */
interface SearchPages
{
    public function url(string $locale, string $query = ''): string;
}
