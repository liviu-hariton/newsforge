<?php

declare(strict_types=1);

namespace App\Modules\Search\Jobs;

use App\Modules\Search\Contracts\ArticleSearch;
use App\Modules\Search\Support\SearchOutbox;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;

/** Applies the pending story changes to the search index. */
#[UniqueFor(30)]
final class ProcessSearchOutbox implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(SearchOutbox $outbox, ArticleSearch $search): void
    {
        $outbox->process($search);
    }
}
