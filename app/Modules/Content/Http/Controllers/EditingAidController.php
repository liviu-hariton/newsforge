<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Models\User;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Content\Actions\SuggestWithAid;
use App\Modules\Content\Ai\EditingAid;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Support\ArticleRules;
use App\Modules\Content\Support\EditingAids;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The editor's AI tab: one aid's proposals for the editor to pick from, never written by themselves. */
final readonly class EditingAidController
{
    public function __invoke(Request $request, EditingAids $aids, SuggestWithAid $suggest, Article $article, string $aid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ArticleRules::canEdit($user, $article), 403);
        $feature = $aids->find($aid);
        abort_unless($feature instanceof EditingAid, 404);

        if (trim((string) $article->body_text) === '') {
            return new JsonResponse(['message' => __('content.ai.nothing_yet')], 422);
        }

        try {
            return new JsonResponse($suggest->handle($feature, $article, $user));
        } catch (AiUnavailable $unavailable) {
            return new JsonResponse(['message' => $unavailable->getMessage(), 'reason' => $unavailable->reason], 422);
        }
    }
}
