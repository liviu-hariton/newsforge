<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;

/**
 * Releases the scheduled and embargoed stories whose time has come, and takes
 * down the published ones whose unpublishing time has passed (every minute).
 */
final readonly class PublishDueArticles
{
    public function __construct(private PublishArticle $publish, private UnpublishArticle $unpublish) {}

    /** @return int the number published or taken down */
    public function handle(): int
    {
        $changed = 0;

        foreach (Article::query()->where('status', ArticleStatus::Scheduled)->where('published_at', '<=', now())->oldest('published_at')->get() as $article) {
            $this->publish->handle($article);
            $changed++;
        }

        foreach (Article::query()->where('status', ArticleStatus::Published)->whereNotNull('unpublish_at')->where('unpublish_at', '<=', now())->oldest('unpublish_at')->get() as $article) {
            $this->unpublish->handle($article);
            $article->forceFill(['unpublish_at' => null])->save();
            $changed++;
        }

        return $changed;
    }
}
