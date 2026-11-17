<?php

declare(strict_types=1);

namespace App\Modules\Search\Console;

use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Support\SearchOutbox;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Description('Apply the pending story changes to the search index')]
#[Signature('search:outbox')]
final class ProcessSearchOutboxCommand extends Command
{
    public function handle(SearchOutbox $outbox, ArticleSearch $search): int
    {
        $this->components->info(sprintf('%d stories brought up to date.', $outbox->process($search)));

        return self::SUCCESS;
    }
}
