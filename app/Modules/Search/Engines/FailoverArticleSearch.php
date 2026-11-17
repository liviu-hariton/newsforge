<?php

declare(strict_types=1);

namespace App\Modules\Search\Engines;

use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Data\SearchQuery;
use App\Modules\Search\Data\SearchResult;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Search that never goes dark (PLAN › Search): the engine answers while it is
 * healthy, PostgreSQL the moment it is not. PostgreSQL's index is always kept
 * in step, so the fallback is never stale; engine failures go back through
 * the outbox and the nightly reconciliation.
 */
final readonly class FailoverArticleSearch implements ArticleSearch
{
    public function __construct(
        private ArticleSearch $engine,
        private ArticleSearch $fallback,
        private CircuitBreaker $breaker,
    ) {}

    public function search(SearchQuery $query): SearchResult
    {
        if ($this->breaker->isOpen()) {
            return $this->fallback->search($query);
        }

        try {
            $result = $this->engine->search($query);
        } catch (Throwable $throwable) {
            if ($this->breaker->failed()) {
                Log::warning('The search engine failed repeatedly; PostgreSQL answers searches for now.', ['error' => $throwable->getMessage()]);
            }

            return $this->fallback->search($query);
        }

        $this->breaker->succeeded();

        return $result;
    }

    public function index(int $articleId): void
    {
        $this->fallback->index($articleId);

        if ($this->breaker->isOpen()) {
            throw new SearchEngineUnavailable('The search engine is unavailable; story '.$articleId.' will be sent later.');
        }

        $this->engine->index($articleId);
    }

    public function rebuild(): int
    {
        $count = $this->fallback->rebuild();
        $this->engine->rebuild();

        return $count;
    }

    public function drift(): array
    {
        return array_values(array_unique([...$this->fallback->drift(), ...$this->engine->drift()]));
    }
}
