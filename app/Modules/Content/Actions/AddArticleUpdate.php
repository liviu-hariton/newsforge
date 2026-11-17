<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Data\ArticleCorrected;
use App\Modules\Content\Data\UpdateKind;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleUpdate;
use App\Support\Romanian;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/**
 * A correction, clarification or update to a published article: a public
 * note on the article and on the corrections page; dateModified moves.
 */
final readonly class AddArticleUpdate
{
    public function __construct(private ConnectionInterface $db, private RecordRevision $revisions) {}

    public function handle(Article $article, UpdateKind $kind, string $note, ?int $userId = null): ArticleUpdate
    {
        if (! $article->isPublished()) {
            throw ValidationException::withMessages(['note' => __('content.updates.only_published')]);
        }

        $update = $this->db->transaction(function () use ($article, $kind, $note, $userId): ArticleUpdate {
            $now = now();
            $update = ArticleUpdate::query()->create([
                'article_id' => $article->id,
                'user_id' => $userId,
                'kind' => $kind,
                'note' => Romanian::commas(trim($note)),
                'published_at' => $now,
            ]);

            $article->forceFill(['content_updated_at' => $now])->save();
            $this->revisions->handle($article, $userId, $kind->label());

            return $update;
        });

        event(new ArticleCorrected($article->id, $article->locale));

        return $update;
    }
}
