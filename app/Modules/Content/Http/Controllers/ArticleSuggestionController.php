<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Models\User;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Content\Actions\SuggestArticleFields;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Support\ArticleRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The editor's "Suggest" button on the SEO tab: proposals for the editor to pick from, never written by itself. */
final readonly class ArticleSuggestionController
{
    public function __invoke(Request $request, SuggestArticleFields $suggest, Article $article): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ArticleRules::canEdit($user, $article), 403);

        if (trim((string) $article->body_text) === '' && trim($article->headline) === '') {
            return new JsonResponse(['message' => __('content.ai.nothing_yet')], 422);
        }

        try {
            return new JsonResponse($suggest->handle($article, $user));
        } catch (AiUnavailable $unavailable) {
            return new JsonResponse(['message' => $unavailable->getMessage(), 'reason' => $unavailable->reason], 422);
        }
    }
}
