<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Body\Document;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\Author;
use App\Modules\Media\Contracts\MediaUsage;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Contracts\TermUsage;

/**
 * How many stories use a category, tag or topic, and which stories and
 * authors use an image: Taxonomy and Media ask before deleting.
 */
final readonly class ContentUsage implements MediaUsage, TermUsage
{
    public function counts(string $type, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $query = match ($type) {
            Terms::CATEGORY => Article::query()->toBase()->whereIn('category_id', $ids)->selectRaw('category_id as term_id, count(*) as uses')->groupBy('category_id'),
            Terms::TAG => Article::query()->getConnection()->table('article_tag')->whereIn('tag_id', $ids)->selectRaw('tag_id as term_id, count(*) as uses')->groupBy('tag_id'),
            Terms::TOPIC => Article::query()->getConnection()->table('article_topic')->whereIn('topic_id', $ids)->selectRaw('topic_id as term_id, count(*) as uses')->groupBy('topic_id'),
            default => null,
        };

        $counts = [];

        foreach ($query?->get() ?? [] as $row) {
            if (is_object($row) && is_numeric($row->term_id ?? null) && is_numeric($row->uses ?? null)) {
                $counts[(int) $row->term_id] = (int) $row->uses;
            }
        }

        return $counts;
    }

    public function usedBy(int $mediaId): array
    {
        $uses = [];

        $articles = Article::query()->where('lead_media_id', $mediaId)
            ->orWhereRaw('body::text LIKE ?', ['%"mediaId":'.$mediaId.'%'])
            ->orWhereRaw('body::text LIKE ?', ['%"mediaIds":[%'])
            ->get(['id', 'headline', 'lead_media_id', 'body']);

        foreach ($articles as $article) {
            if ($article->lead_media_id === $mediaId || in_array($mediaId, Document::mediaIds($article->body), true)) {
                $uses[] = ['label' => $article->headline, 'url' => route('admin.content.articles.edit', $article)];
            }
        }

        foreach (Author::query()->where('photo_media_id', $mediaId)->get(['id', 'name']) as $author) {
            $uses[] = ['label' => $author->name, 'url' => route('admin.content.authors.edit', $author)];
        }

        return $uses;
    }
}
