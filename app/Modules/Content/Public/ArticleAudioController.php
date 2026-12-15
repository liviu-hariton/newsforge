<?php

declare(strict_types=1);

namespace App\Modules\Content\Public;

use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleAudio;
use App\Modules\Content\Support\Narration;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Data\ArticleAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * "Listen to this story": the audio of a published story, only while it still reads the same, and only to readers the
 * access policy lets read it in full (members-only audio is members-only too). Byte ranges work, for seeking.
 */
final readonly class ArticleAudioController
{
    public function __construct(private AccessPolicy $access) {}

    public function __invoke(Request $request, int $article): BinaryFileResponse
    {
        $story = Article::query()->find($article);
        abort_unless($story instanceof Article && $story->isPublished(), 404);
        $audio = ArticleAudio::query()->where('article_id', $story->id)->first();
        abort_unless($audio instanceof ArticleAudio && $audio->matches(Narration::hash($story)) && Storage::disk(ArticleAudio::DISK)->exists((string) $audio->path), 404);

        $decision = $this->access->decide($request, new ArticleAccess($story->id, $story->is_premium, $story->category_id, $story->genre->value, $story->locale));
        abort_unless($decision->full, 403);

        $response = response()->file(Storage::disk(ArticleAudio::DISK)->path((string) $audio->path), ['Content-Type' => 'audio/mpeg', 'Content-Disposition' => 'inline; filename="'.$story->slug.'.mp3"', 'X-Content-Type-Options' => 'nosniff', 'X-Robots-Tag' => 'noindex']);

        // Free stories may be cached by the browser; members-only audio never leaves it for a shared cache.
        return $this->access->gated(new ArticleAccess($story->id, $story->is_premium, $story->category_id, $story->genre->value, $story->locale))
            ? $response->setPrivate()->setMaxAge(0)
            : $response->setPublic()->setMaxAge(3600);
    }
}
