<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use App\Modules\Search\Contracts\ArticleSearch;
use Illuminate\Contracts\Container\Container;

/** Picks the engine searches and indexing go through right now. */
final readonly class SearchEngines
{
    public function __construct(private Container $container) {}

    public function current(): ArticleSearch
    {
        return $this->postgres();
    }

    public function postgres(): PostgresArticleSearch
    {
        return $this->container->make(PostgresArticleSearch::class);
    }
}
