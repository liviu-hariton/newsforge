<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Listeners;

use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\Distribution\Actions\QueueIndexNow;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Support\Facades\Cache;

/**
 * A story was published, changed, corrected or taken down: its address goes
 * to IndexNow (a taken-down one too, so engines drop it) and the cached
 * sitemaps are rebuilt on the next request.
 */
final readonly class QueueChangedArticle
{
    public function __construct(private QueueIndexNow $queue, private SlugRegistry $slugs) {}

    public function handle(ArticlePublished|ArticleEdited|ArticleCorrected|ArticleUnpublished $event): void
    {
        $url = $this->slugs->lastUrl('article', $event->articleId, $event->locale);

        if ($url !== null) {
            $this->queue->handle([$url]);
        }

        Cache::forget('sitemap:news');
        Cache::forget('sitemap:index');
    }
}
