<?php

declare(strict_types=1);

namespace App\Modules\Search\Support;

use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Search\Actions\TestSearchConnection;
use App\Modules\Search\Engines\TypesenseConnection;
use App\Modules\Search\Settings\SearchSettings;
use Illuminate\Database\ConnectionInterface;
use Throwable;

/**
 * The search engine's test for the install wizard: Typesense's full test when
 * Settings → Search uses it, otherwise PostgreSQL's full-text search (which
 * needs the unaccent extension for Romanian diacritics).
 */
final readonly class SearchServiceCheck
{
    public function __construct(
        private SearchSettings $settings,
        private TestSearchConnection $typesense,
        private ConnectionInterface $db,
    ) {}

    public function handle(): CheckReport
    {
        $connection = TypesenseConnection::fromSettings($this->settings);

        if ($connection instanceof TypesenseConnection) {
            return $this->typesense->handle($connection);
        }

        try {
            $found = $this->db->scalar("SELECT to_tsvector('simple', unaccent('Știri din Tulcea')) @@ plainto_tsquery('simple', unaccent('stiri'))");
            $step = new CheckStep('postgres', $found === true ? CheckStep::PASSED : CheckStep::FAILED);
        } catch (Throwable $throwable) {
            $step = new CheckStep('postgres', CheckStep::FAILED, $throwable->getMessage());
        }

        return new CheckReport([$step], 'search.settings.steps');
    }
}
