<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Content\Models\Article;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;

/** Headline variants for a story: the editor picks one for the headline, or for a headline test. */
final readonly class Headlines implements EditingAid
{
    public const string KEY = 'headlines';

    public const int COUNT = 5;

    public const int MAX = 110;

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
        return ['headline' => Proposals::strings($answer->structured['headlines'] ?? [], self::MAX, self::COUNT)];
    }

    public function fields(): array
    {
        return ['headline'];
    }

    private function build(string $headline, string $text, string $locale): AiRequest
    {
        $language = SeoFields::LANGUAGES[$locale] ?? $locale;
        $count = self::COUNT;

        return new AiRequest(
            task: <<<TXT
                Propose {$count} headlines for the news story in the data, in {$language}, each at most 100 characters.
                - The main news first, with an active verb; name the place when it matters.
                - Make them different: one plain, one leading with the consequence for readers, one under 60 characters, one a search engine would match, one with the most striking fact.
                - No clickbait, no question headlines, no quotes or numbers that are not in the data, no site name.
                Use only facts from the data. Keep names, numbers and quotes exactly as written there.
                TXT,
            data: array_filter(['current_headline' => trim($headline), 'story' => Str::limit(trim($text), SeoFields::TEXT_LIMIT, '…')], static fn (string $value): bool => $value !== ''),
            instructions: 'You write headlines for a news site, as a careful senior copy editor.',
            schema: static fn (JsonSchema $schema): array => ['headlines' => $schema->array()->items($schema->string())->required()],
            demo: static fn (): array => ['headlines' => array_values(array_filter([trim($headline), Proposals::firstSentence($text, self::MAX)]))],
        );
    }
}
