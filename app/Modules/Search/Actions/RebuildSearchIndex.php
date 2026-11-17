<?php

declare(strict_types=1);

namespace App\Modules\Search\Actions;

use App\Modules\Search\Engines\SearchEngines;
use App\Modules\Search\Engines\TypesenseConnection;
use App\Modules\Search\Settings\SearchSettings;
use App\Modules\Search\Support\SearchOutbox;

/**
 * Rebuilds the index of the engine chosen in Settings → Search. PostgreSQL is
 * always rebuilt (it is the fallback); for Typesense a new collection is
 * filled and the alias swapped, then Typesense starts answering and stories
 * changed while it was building go through the outbox.
 */
final readonly class RebuildSearchIndex
{
    public function __construct(
        private SearchEngines $engines,
        private SearchSettings $settings,
        private SearchOutbox $outbox,
    ) {}

    /** @return int the stories indexed */
    public function handle(): int
    {
        $count = $this->engines->postgres()->rebuild();
        $connection = TypesenseConnection::fromSettings($this->settings);

        if (! $connection instanceof TypesenseConnection) {
            return $count;
        }

        $typesense = $this->engines->typesense($connection);
        $count = $typesense->rebuild();

        // Settings may have changed while it was building: only the connection built for goes live.
        $this->settings->refresh();
        $current = TypesenseConnection::fromSettings($this->settings);

        if ($current instanceof TypesenseConnection && $current->fingerprint() === $connection->fingerprint()) {
            $this->settings->built_for = $connection->fingerprint();
            $this->settings->save();
            $this->outbox->push($typesense->drift());
        }

        return $count;
    }
}
