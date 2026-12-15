<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Content\Models\Article;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;

/** The story's key points, three to five short sentences, for the box at the top of the story. */
final readonly class KeyPoints implements EditingAid
{
    public const string KEY = 'key_points';

    public const int MAX_POINTS = 5;

    public const int MAX = 200;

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
        return ['key_points' => Proposals::strings($answer->structured['points'] ?? [], self::MAX, self::MAX_POINTS)];
    }

    public function fields(): array
    {
        return ['key_points'];
    }

    private function build(string $headline, string $text, string $locale): AiRequest
    {
        $language = SeoFields::LANGUAGES[$locale] ?? $locale;

        return new AiRequest(
            task: <<<TXT
                Write the key points of the news story in the data, in {$language}: three to five short sentences, each at most 200 characters, most important first.
                Each point states one fact from the story, complete on its own; together they tell a reader in a hurry what happened, to whom, where, and what comes next.
                Use only facts from the data. Keep names, numbers and quotes exactly as written there. No opinions, no facts the story does not give.
                TXT,
            data: array_filter(['headline' => trim($headline), 'story' => Str::limit(trim($text), SeoFields::TEXT_LIMIT, '…')], static fn (string $value): bool => $value !== ''),
            instructions: 'You summarise news stories for readers in a hurry, as a careful editor.',
            schema: static fn (JsonSchema $schema): array => ['points' => $schema->array()->items($schema->string())->required()],
            demo: static fn (): array => ['points' => Proposals::sentences($text, 3, self::MAX)],
        );
    }
}
