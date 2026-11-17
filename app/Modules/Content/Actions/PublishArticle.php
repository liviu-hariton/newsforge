<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Body\Document;
use App\Modules\Content\Data\ArticlePublished;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

/**
 * Publishes an article now, or schedules it for a later time. Publishing
 * claims its address and releases its embargoed images with it.
 */
final readonly class PublishArticle
{
    public function __construct(
        private ConnectionInterface $db,
        private SlugRegistry $slugs,
        private MediaLibrary $media,
        private RecordRevision $revisions,
    ) {}

    public function handle(Article $article, ?CarbonImmutable $at = null, ?int $userId = null): Article
    {
        if ($at instanceof CarbonImmutable && $at->isFuture()) {
            $article->forceFill(['status' => ArticleStatus::Scheduled, 'published_at' => $at, 'updated_by' => $userId])->save();

            return $article;
        }

        $article = $this->db->transaction(function () use ($article, $userId): Article {
            $now = CarbonImmutable::now();
            $publishedAt = $article->status === ArticleStatus::Scheduled && $article->published_at !== null ? $article->published_at : $now;

            $this->slugs->claim(Article::TYPE, $article->id, $article->locale, $article->slug);

            foreach (array_values(array_unique(array_filter([$article->lead_media_id, ...Document::mediaIds($article->body)]))) as $mediaId) {
                $this->media->publish($mediaId);
            }

            $article->forceFill([
                'status' => ArticleStatus::Published,
                'published_at' => $publishedAt,
                'first_published_at' => $article->first_published_at ?? $publishedAt,
                'unpublished_at' => null,
                'updated_by' => $userId ?? $article->updated_by,
            ])->save();

            $this->revisions->handle($article, $userId, __('content.revisions.published'));

            return $article;
        });

        event(new ArticlePublished($article->id, $article->locale));

        return $article;
    }
}
