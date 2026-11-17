<?php

declare(strict_types=1);

namespace App\Modules\Search\Console;

use App\Modules\Search\Contracts\ArticleSearch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Rebuild the search index (searches keep answering from the old index until the new one is ready)')]
#[Signature('search:rebuild')]
final class RebuildSearchCommand extends Command
{
    public function handle(ArticleSearch $search): int
    {
        $this->components->info(sprintf('%d stories indexed.', $search->rebuild()));

        return self::SUCCESS;
    }
}
