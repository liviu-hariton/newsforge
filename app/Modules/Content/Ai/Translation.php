<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use App\Modules\Ai\Contracts\FeatureBench;
use App\Modules\Ai\Contracts\Glossary as NewsroomGlossary;
use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Support\Glossary;
use App\Modules\Content\Support\Segments;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * Drafts a story's version for another edition (PLAN › AI › Translation): the headline, subheadline, standfirst, key
 * points and every text run of the body go out as numbered segments with the glossary entries they use, and come back
 * in the same places. The draft stays a draft until an editor reviews and publishes it.
 */
final readonly class Translation implements FeatureBench
{
    public const string KEY = 'translation';

    /** The longest story sent in one request, in characters (about 10,000 words). */
    public const int TEXT_LIMIT = 60_000;

    public function __construct(private NewsroomGlossary $glossary) {}

    public function request(string $sample, string $locale): AiRequest
    {
        return $this->build(['b1' => $sample], $locale, $locale === 'en' ? 'ro' : 'en');
    }

    /** @return array<string, string> segment id => text: the story's fields (h, sh, sf, k1…) and its body (b1…) */
    public static function segments(Article $article): array
    {
        $segments = array_filter(['h' => $article->headline, 'sh' => (string) $article->subheadline, 'sf' => (string) $article->standfirst], static fn (string $text): bool => trim($text) !== '');

        foreach (array_values($article->key_points ?? []) as $i => $point) {
            $segments['k'.($i + 1)] = $point;
        }

        return $segments + Segments::extract($article->body);
    }

    /** @param array<string, string> $segments */
    public function forSegments(array $segments, string $from, string $to): AiRequest
    {
        return $this->build($segments, $from, $to);
    }

    /**
     * The translated segments, by id: strings only, for ids that were sent.
     *
     * @param  array<string, string>  $sent
     * @return array<string, string>
     */
    public static function translated(AiAnswer $answer, array $sent): array
    {
        $out = [];

        foreach ((array) ($answer->structured['segments'] ?? []) as $segment) {
            if (is_array($segment) && is_string($segment['id'] ?? null) && is_string($segment['text'] ?? null) && isset($sent[$segment['id']])) {
                $out[$segment['id']] = trim(strip_tags($segment['text']));
            }
        }

        return $out;
    }

    /** @param array<string, string> $segments */
    private function build(array $segments, string $from, string $to): AiRequest
    {
        $source = SeoFields::LANGUAGES[$from] ?? $from;
        $target = SeoFields::LANGUAGES[$to] ?? $to;
        $glossary = Glossary::forText(Glossary::parse($this->glossary->text()), implode("\n", $segments));
        $data = ['segments' => (string) json_encode($segments, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)];

        if ($glossary !== '') {
            $data['glossary'] = $glossary;
        }

        return new AiRequest(
            task: <<<TXT
                Translate the news story in the data from {$source} to {$target}, for readers of a news site in {$target}.
                The segments are a JSON object: id => text. Return every segment, with the same id, translated. Keep each segment's meaning inside that segment: they are joined back in order, so a sentence split across segments stays split the same way.
                - h is the headline, sh the subheadline, sf the standfirst, k1… the key points, b1… the body: write each as a news editor in {$target} would.
                - Use the glossary: a term on either side of “=” becomes its counterpart in {$target}; a term marked “keep as written” stays as it is.
                - Keep names of people, places and organisations, numbers, dates, quotes' meaning and facts exactly; convert nothing (no units, no currencies). Translate quotes faithfully.
                - Add nothing, leave nothing out, no notes.
                TXT,
            data: $data,
            instructions: 'You are a news translator: faithful, idiomatic, and you never add or drop a fact.',
            schema: static fn (JsonSchema $schema): array => ['segments' => $schema->array()->items($schema->object([
                'id' => $schema->string()->required(),
                'text' => $schema->string()->required(),
            ]))->required()],
            // The demo provider sends nothing: it hands the text back as it was, for the editor to translate.
            demo: static function () use ($segments): array {
                $out = [];

                foreach ($segments as $id => $text) {
                    $out[] = ['id' => $id, 'text' => $text];
                }

                return ['segments' => $out];
            },
        );
    }
}
