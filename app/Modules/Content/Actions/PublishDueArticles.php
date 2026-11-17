<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;

/** Publishes the scheduled articles whose time has come (every minute). */
final readonly class PublishDueArticles
{
    public function __construct(private PublishArticle $publish) {}

    /** @return int the number published */
    public function handle(): int
    {
        $published = 0;

        foreach (Article::query()->where('status', ArticleStatus::Scheduled)->where('published_at', '<=', now())->oldest('published_at')->get() as $article) {
            $this->publish->handle($article);
            $published++;
        }

        return $published;
    }
}
