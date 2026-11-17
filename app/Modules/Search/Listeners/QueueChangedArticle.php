<?php

declare(strict_types=1);

namespace App\Modules\Search\Listeners;

use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\Search\Support\SearchOutbox;

/** A story went live, changed or came down: its index entry follows. */
final readonly class QueueChangedArticle
{
    public function __construct(private SearchOutbox $outbox) {}

    public function handle(ArticlePublished|ArticleEdited|ArticleCorrected|ArticleUnpublished $event): void
    {
        $this->outbox->push([$event->articleId]);
    }
}
