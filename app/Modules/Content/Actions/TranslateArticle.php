<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Ai\Contracts\AiDisclosures;
use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Content\Ai\Translation;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleTranslation;
use App\Modules\Content\Support\Segments;
use Illuminate\Support\Str;

/**
 * Translates a draft from its source story and saves the result into the draft. It stops when the draft was changed
 * since it was created (someone started on it by hand) or the story is too long for one request. The translated
 * fields come with a token: the first editor to save the draft is recorded as their reviewer (AI Act Art. 50).
 */
final readonly class TranslateArticle
{
    /** The fields a translation writes, recorded as AI-assisted when the draft is first saved. */
    public const array FIELDS = ['headline', 'subheadline', 'standfirst', 'key_points', 'body'];

    public function __construct(private Assistant $assistant, private AiDisclosures $disclosures, private Translation $feature, private SaveArticle $save) {}

    public function handle(ArticleTranslation $run): void
    {
        $draft = $run->article;
        $source = Article::query()->find($run->source_id);

        if (! $source instanceof Article) {
            $this->fail($run, 'source');

            return;
        }

        // Edited by hand since it was started: the translation would overwrite someone's work.
        if ($draft->updated_at !== null && $draft->updated_at->greaterThan($run->created_at->addSeconds(5))) {
            $this->fail($run, 'edited');

            return;
        }

        $segments = Translation::segments($source);

        if (mb_strlen(implode('', $segments)) > Translation::TEXT_LIMIT) {
            $this->fail($run, 'too_long');

            return;
        }

        $run->forceFill(['status' => ArticleTranslation::RUNNING])->save();

        try {
            $answer = $this->assistant->ask(Translation::KEY, $this->feature->forSegments($segments, $source->locale, $draft->locale), $run->requested_by);
        } catch (AiUnavailable $unavailable) {
            $this->fail($run, $unavailable->reason);

            return;
        }

        $done = Translation::translated($answer, $segments);
        $text = static fn (string $id, ?string $fallback): ?string => $done[$id] ?? $fallback;
        $points = [];

        foreach (array_values($source->key_points ?? []) as $i => $point) {
            $points[] = $text('k'.($i + 1), $point) ?? $point;
        }

        $headline = $text('h', $source->headline) ?? $source->headline;

        $this->save->handle($draft, [
            'locale' => $draft->locale,
            // The draft was never published: its address follows the translated headline.
            'slug' => Str::slug($headline),
            'headline' => $headline,
            'subheadline' => $text('sh', $source->subheadline),
            'standfirst' => $text('sf', $source->standfirst),
            'key_points' => $points,
            'body' => Segments::apply($source->body, $done),
            'genre' => $draft->genre->value,
            'genre_data' => $draft->genre_data ?? [],
            'category_id' => $draft->category_id,
            'lead_media_id' => $draft->lead_media_id,
            'is_premium' => $draft->is_premium,
            'author_ids' => $draft->authorIds(),
            'topic_ids' => $draft->topicIds(),
        ], $run->requested_by);

        $run->forceFill([
            'status' => ArticleTranslation::DONE,
            'provider' => $answer->provider,
            'model' => $answer->model,
            'missing' => count(array_diff_key($segments, $done)),
            'token' => $this->disclosures->token(Translation::KEY, Article::TYPE, $draft->id, self::FIELDS, $answer, $run->requested_by ?? 0, ArticleTranslation::REVIEW_DAYS * 86_400),
        ])->save();
    }

    public function fail(ArticleTranslation $run, string $reason): void
    {
        $run->forceFill(['status' => ArticleTranslation::FAILED, 'reason' => mb_substr($reason, 0, 40)])->save();
    }
}
