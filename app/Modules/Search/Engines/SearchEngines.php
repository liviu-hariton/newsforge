<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use App\Modules\Content\Contracts\ArticleDocuments;
use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Settings\SearchSettings;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Container\Container;
use Psr\Http\Client\ClientInterface;
use Typesense\Client;

/**
 * Picks the search engine from Settings → Search. Typesense answers only when
 * its index is built for the connection now set up; until then (and on a
 * fresh install, before the settings exist) PostgreSQL answers alone.
 */
final readonly class SearchEngines
{
    /** @param ClientInterface|null $http the HTTP client for Typesense; tests pass one that plays the server */
    public function __construct(
        private Container $container,
        private Repository $cache,
        private ?ClientInterface $http = null,
    ) {}

    /** The engine searches and indexing go through right now. */
    public function current(): ArticleSearch
    {
        $settings = $this->settings();
        $connection = $settings instanceof SearchSettings ? TypesenseConnection::fromSettings($settings) : null;

        if (! $connection instanceof TypesenseConnection || $settings?->built_for !== $connection->fingerprint()) {
            return $this->postgres();
        }

        return new FailoverArticleSearch($this->typesense($connection), $this->postgres(), $this->breaker());
    }

    public function typesense(TypesenseConnection $connection): TypesenseArticleSearch
    {
        return new TypesenseArticleSearch($this->connect($connection), $connection->collection, $this->container->make(ArticleDocuments::class));
    }

    public function connect(TypesenseConnection $connection): Client
    {
        return $connection->client($this->http);
    }

    public function postgres(): PostgresArticleSearch
    {
        return $this->container->make(PostgresArticleSearch::class);
    }

    /** Open while Typesense keeps failing and PostgreSQL answers instead. */
    public function breaker(): CircuitBreaker
    {
        return new CircuitBreaker($this->cache, 'search');
    }

    public function settings(): ?SearchSettings
    {
        $settings = rescue(fn (): mixed => $this->container->make(SearchSettings::class), null, report: false);

        return $settings instanceof SearchSettings ? $settings : null;
    }
}
