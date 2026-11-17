<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\ArticleUnpublished;
use App\Modules\Content\Models\Article;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Database\ConnectionInterface;

/**
 * Takes an article down (or cancels a scheduled one). Its address answers
 * 410 Gone, so search engines drop it.
 */
final readonly class UnpublishArticle
{
    public function __construct(private ConnectionInterface $db, private SlugRegistry $slugs, private RecordRevision $revisions) {}

    public function handle(Article $article, ?int $userId = null): Article
    {
        $wasLive = $article->isPublished();
        $this->db->transaction(function () use ($article, $userId, $wasLive): void {
            $this->slugs->retire(Article::TYPE, $article->id);
            $article->forceFill([
                'status' => $wasLive ? ArticleStatus::Unpublished : ArticleStatus::Draft,
                'unpublished_at' => $wasLive ? now() : null,
                'updated_by' => $userId,
            ])->save();

            if ($wasLive) {
                $this->revisions->handle($article, $userId, __('content.revisions.unpublished'));
            }
        });

        if ($wasLive) {
            event(new ArticleUnpublished($article->id, $article->locale));
        }

        return $article;
    }
}
