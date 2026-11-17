<?php

declare(strict_types=1);

namespace App\Modules\Search\Console;

use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Support\SearchOutbox;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Find stories whose search entry is missing, stale or left over, and send them again')]
#[Signature('search:reconcile')]
final class ReconcileSearchCommand extends Command
{
    public function handle(ArticleSearch $search, SearchOutbox $outbox): int
    {
        $drift = $search->drift();
        $outbox->push($drift);
        $this->components->info(sprintf('%d stories sent again.', count($drift)));

        return self::SUCCESS;
    }
}
