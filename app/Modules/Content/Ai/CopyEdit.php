<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Content\Models\Article;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;

/**
 * A copy-edit against the house style (Settings → AI › How the newsroom writes, which the gate adds to every
 * request): a list of passages with a proposed change and the reason. The editor makes the changes they agree with
 * in the text; nothing is changed by the aid.
 */
final readonly class CopyEdit implements EditingAid
{
    public const string KEY = 'copy_edit';

    public const int COUNT = 25;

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
        return $this->build($article->headline."\n\n".$article->standfirst, (string) $article->body_text, $article->locale);
    }

    /** @return array{issues: list<array{quote: string, suggestion: string, reason: string}>} */
    public function proposals(AiAnswer $answer): array
    {
        $issues = [];

        foreach ((array) ($answer->structured['issues'] ?? []) as $issue) {
            if (! is_array($issue)) {
                continue;
            }

            // The passage as written, spaces kept: a double space is one of the things it finds.
            $quote = Proposals::exact($issue['quote'] ?? null);
            $suggestion = Proposals::exact($issue['suggestion'] ?? null);
            $reason = Proposals::clean($issue['reason'] ?? null);

            if ($quote !== '' && $suggestion !== '' && $quote !== $suggestion) {
                $issues[] = ['quote' => Str::limit($quote, 300, '…'), 'suggestion' => Str::limit($suggestion, 300, '…'), 'reason' => Str::limit($reason, 200, '…')];
            }
        }

        return ['issues' => array_slice($issues, 0, self::COUNT)];
    }

    public function fields(): array
    {
        return [];
    }

    private function build(string $top, string $text, string $locale): AiRequest
    {
        $language = SeoFields::LANGUAGES[$locale] ?? $locale;
        $count = self::COUNT;

        return new AiRequest(
            task: <<<TXT
                Copy-edit the news story in the data, written in {$language}, against the newsroom's style and the language's standard spelling and grammar.
                List at most {$count} problems, in the order they appear: spelling, grammar, punctuation, diacritics, the newsroom's style rules, inconsistent spelling of a name, a number that disagrees with itself, an unclear sentence.
                For each: quote, the exact passage as written (a few words, enough to find it); suggestion, the passage corrected; reason, a few words.
                Never change facts, names, numbers or quotes; do not rewrite for taste. If nothing needs changing, return an empty list.
                TXT,
            data: array_filter(['headline_and_standfirst' => trim($top), 'story' => Str::limit(trim($text), SeoFields::TEXT_LIMIT, '…')], static fn (string $value): bool => $value !== ''),
            instructions: 'You are the copy desk of a news site: precise, sparing, and you never change what a story says.',
            schema: static fn (JsonSchema $schema): array => ['issues' => $schema->array()->items($schema->object([
                'quote' => $schema->string()->required(),
                'suggestion' => $schema->string()->required(),
                'reason' => $schema->string()->required(),
            ]))->required()],
            demo: static fn (): array => ['issues' => Proposals::doubleSpaces($text)],
        );
    }
}
