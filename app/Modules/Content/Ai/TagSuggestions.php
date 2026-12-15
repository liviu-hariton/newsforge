<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Content\Models\Article;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tags for a story: the people, places, organisations and subjects it is about, the newsroom's existing tags first.
 * A tag is metadata a person adds with a click, so nothing is recorded under Art. 50.
 */
final readonly class TagSuggestions implements EditingAid
{
    public const string KEY = 'tags';

    public const int COUNT = 8;

    /** The most-used tags of the edition sent along, so the model prefers them over near-duplicates. */
    public const int KNOWN = 300;

    public function __construct(private Terms $terms) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function request(string $sample, string $locale): AiRequest
    {
        return $this->build('', $sample, $locale);
    }

    public function forStory(Article $article): AiRequest
    {
        return $this->build($article->headline, (string) $article->body_text, $article->locale);
    }

    public function proposals(AiAnswer $answer): array
    {
        return ['tags' => Proposals::strings($answer->structured['tags'] ?? [], 60, self::COUNT)];
    }

    public function fields(): array
    {
        return [];
    }

    /** @return list<string> the edition's most-used tag names */
    private function known(string $locale): array
    {
        $ids = [];

        foreach (DB::table('article_tag')->select('tag_id')->groupBy('tag_id')->orderByRaw('count(*) desc')->limit(self::KNOWN)->pluck('tag_id') as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        $names = [];

        foreach ($this->terms->many(Terms::TAG, $ids, $locale) as $term) {
            $names[] = $term->name;
        }

        return $names;
    }

    private function build(string $headline, string $text, string $locale): AiRequest
    {
        $language = SeoFields::LANGUAGES[$locale] ?? $locale;
        $known = $this->known($locale);
        $count = self::COUNT;

        return new AiRequest(
            task: <<<TXT
                Propose up to {$count} tags for the news story in the data, in {$language}: the people, places, organisations and subjects it is mainly about, most important first.
                - When one of the known_tags fits, use it exactly as written there.
                - Names in full as the story gives them (“Ion Popescu”, not “Popescu”); places by their usual name; subjects in two or three words.
                - Only what the story is about, not everything it mentions in passing.
                TXT,
            data: array_filter([
                'headline' => trim($headline),
                'story' => Str::limit(trim($text), SeoFields::TEXT_LIMIT, '…'),
                'known_tags' => implode("\n", $known),
            ], static fn (string $value): bool => $value !== ''),
            instructions: 'You index news stories for a newsroom archive.',
            schema: static fn (JsonSchema $schema): array => ['tags' => $schema->array()->items($schema->string())->required()],
            demo: static fn (): array => ['tags' => Proposals::knownIn($known, $headline.' '.$text, self::COUNT)],
        );
    }
}
