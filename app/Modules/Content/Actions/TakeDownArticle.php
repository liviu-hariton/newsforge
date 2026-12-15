<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Models\User;
use App\Modules\Content\Body\Document;
use App\Modules\Content\Data\TakedownReason;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\LegalTakedown;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use Illuminate\Database\ConnectionInterface;

/**
 * Takes a story down for a legal reason (PLAN › Legal archive): a frozen copy
 * of what readers saw goes to the legal archive, the story is unpublished
 * (its address answers 410) and locked until the takedown is lifted.
 */
final readonly class TakeDownArticle
{
    public function __construct(private ConnectionInterface $db, private UnpublishArticle $unpublish, private SlugRegistry $slugs) {}

    public function handle(Article $article, TakedownReason $reason, ?string $reference, ?string $note, bool $publicNotice, User $by): LegalTakedown
    {
        return $this->db->transaction(function () use ($article, $reason, $reference, $note, $publicNotice, $by): LegalTakedown {
            $article->loadMissing('authors');
            $snapshot = RecordRevision::snapshot($article) + [
                'body' => Document::normalise($article->body),
                'status' => $article->status->value,
                'published_at' => $article->published_at?->toIso8601String(),
                'first_published_at' => $article->first_published_at?->toIso8601String(),
                'authors' => $article->authors->pluck('name')->all(),
                'locale' => $article->locale,
            ];

            $takedown = LegalTakedown::query()->create([
                'article_id' => $article->id,
                'reason' => $reason,
                'reference' => $reference,
                'note' => $note,
                'public_notice' => $publicNotice,
                'snapshot' => $snapshot,
                'url' => $this->slugs->url(Article::TYPE, $article->id, $article->locale),
                'taken_by' => $by->id,
            ]);

            if ($article->isPublished() || $article->status->value === 'scheduled') {
                $this->unpublish->handle($article, $by->id);
            }

            $article->forceFill(['legal_hold_at' => now()])->save();
            activity('content')->causedBy($by)->performedOn($article)->withProperties(['reason' => $reason->value, 'reference' => $reference])->log('taken down for a legal reason');

            return $takedown;
        });
    }
}
