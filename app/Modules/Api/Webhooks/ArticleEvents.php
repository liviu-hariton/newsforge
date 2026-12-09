<?php

declare(strict_types=1);

namespace App\Modules\Api\Webhooks;

use App\Modules\Api\Actions\QueueWebhook;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\ArticleEdited;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Content\Data\ArticleUnpublished;

/**
 * Content's story events, as webhook deliveries: the story's id, edition,
 * address, headline and dates while it is live; only the id and edition once
 * it is gone.
 */
final readonly class ArticleEvents
{
    public function __construct(private Articles $articles, private QueueWebhook $queue) {}

    public function handle(ArticlePublished|ArticleEdited|ArticleCorrected|ArticleUnpublished $event): void
    {
        $name = match (true) {
            $event instanceof ArticlePublished => 'article.published',
            $event instanceof ArticleEdited => 'article.updated',
            $event instanceof ArticleCorrected => 'article.corrected',
            default => 'article.unpublished',
        };

        $story = $event instanceof ArticleUnpublished ? null : $this->articles->find($event->articleId);

        $this->queue->handle($name, [
            'id' => $event->articleId,
            'locale' => $event->locale,
            'url' => $story?->url,
            'headline' => $story?->headline,
            'published_at' => $story instanceof ArticleSummary ? $story->publishedAt->utc()->toIso8601ZuluString() : null,
            'modified_at' => $story?->modifiedAt?->utc()->toIso8601ZuluString(),
        ]);
    }
}
