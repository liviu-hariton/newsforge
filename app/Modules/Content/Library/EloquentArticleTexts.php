<?php

declare(strict_types=1);

namespace App\Modules\Content\Library;

use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Contracts\ArticleTexts;
use App\Modules\Content\Data\ArticleText;
use App\Modules\Content\Models\Article;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Data\ArticleAccess;

final readonly class EloquentArticleTexts implements ArticleTexts
{
    public function __construct(private Renderer $renderer, private AccessPolicy $access) {}

    public function forPartner(int $id, bool $fullText): ?ArticleText
    {
        $article = Article::query()->live()->find($id);

        if (! $article instanceof Article) {
            return null;
        }

        $decision = $this->access->forApi(new ArticleAccess($article->id, $article->is_premium, $article->category_id, $article->genre->value, $article->locale), $fullText);

        return new ArticleText(
            html: $this->renderer->html($article->body, $article->locale, $decision->full ? null : $decision->teaserBlocks),
            wordCount: $decision->full ? $article->word_count : 0,
            full: $decision->full,
        );
    }
}
