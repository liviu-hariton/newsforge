<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Jobs\TranslateStory;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleTranslation;
use Illuminate\Validation\ValidationException;

/**
 * "Translate with AI": starts the story's draft for another edition, as "Create the version" does, and queues its
 * translation. A story can be long, so the model works on it in the background; the draft's page follows it.
 */
final readonly class StartAiTranslation
{
    public function __construct(private CreateTranslation $translations) {}

    public function handle(Article $source, string $locale, int $userId): Article
    {
        $exists = Article::query()->where('translation_group', $source->translation_group)->where('locale', $locale)->exists();

        // Never over an existing version: someone may already be working on it.
        if ($exists) {
            throw ValidationException::withMessages(['locale' => __('content.translate_ai.exists')]);
        }

        $draft = $this->translations->handle($source, $locale, $userId);
        $run = ArticleTranslation::query()->create(['article_id' => $draft->id, 'source_id' => $source->id, 'requested_by' => $userId, 'status' => ArticleTranslation::QUEUED]);
        dispatch(new TranslateStory($run->id));

        return $draft;
    }
}
