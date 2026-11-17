<?php

declare(strict_types=1);

namespace App\Modules\Search\Actions;

use App\Modules\Platform\Data\CheckReport;
use App\Modules\Search\Data\SearchDriver;
use App\Modules\Search\Engines\SearchCheckFailed;
use App\Modules\Search\Engines\TypesenseConnection;
use App\Modules\Search\Jobs\RebuildSearch;
use App\Modules\Search\Settings\SearchSettings;

/**
 * Saves Settings → Search. Typesense is tested before it is saved; a new
 * cluster or alias gets its index built on the queue, and PostgreSQL keeps
 * answering until the index is ready, so searches never come back empty.
 */
final readonly class SaveSearchSettings
{
    public function __construct(
        private SearchSettings $settings,
        private TestSearchConnection $test,
    ) {}

    /** @throws SearchCheckFailed */
    public function handle(SearchDriver $driver, ?TypesenseConnection $connection): ?CheckReport
    {
        $report = $driver === SearchDriver::Typesense && $connection instanceof TypesenseConnection ? $this->test->handle($connection) : null;

        if ($report instanceof CheckReport && ! $report->passed()) {
            throw new SearchCheckFailed($report);
        }

        $this->settings->driver = $driver->value;

        if ($connection instanceof TypesenseConnection) {
            $this->settings->nodes = $connection->nodes;
            $this->settings->api_key = $connection->apiKey;
            $this->settings->collection = $connection->collection;
            $this->settings->timeout = $connection->timeout;
        }

        if ($driver === SearchDriver::Postgres) {
            // Typesense misses every change from now on: going back to it builds a fresh index.
            $this->settings->built_for = null;
        }

        $this->settings->save();

        if ($driver === SearchDriver::Typesense && $connection instanceof TypesenseConnection && $this->settings->built_for !== $connection->fingerprint()) {
            dispatch(new RebuildSearch);
        }

        return $report;
    }
}
