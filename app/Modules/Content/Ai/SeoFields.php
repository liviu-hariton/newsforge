<?php

declare(strict_types=1);

namespace App\Modules\Content\Ai;

use App\Modules\Ai\Contracts\FeatureBench;
use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;

/**
 * The first AI feature (PLAN › AI › Editing aids): the search title, the search description and the standfirst,
 * proposed from a story's text for the editor to pick, edit or ignore. Without AI the editor writes them, as before;
 * the demo provider answers with what a person would start from (the headline, the opening sentences).
 */
final readonly class SeoFields implements FeatureBench
{
    public const string KEY = 'seo_fields';

    /** Field => [the most characters it may have, how many proposals]. */
    public const array FIELDS = [
        'seo_title' => [60, 3],
        'seo_description' => [155, 3],
        'standfirst' => [280, 2],
    ];

    /** The longest stretch of the story sent along. */
    public const int TEXT_LIMIT = 12_000;

    public const array LANGUAGES = ['ro' => 'Romanian', 'en' => 'English', 'hu' => 'Hungarian', 'de' => 'German', 'fr' => 'French', 'uk' => 'Ukrainian', 'bg' => 'Bulgarian'];

    public function request(string $sample, string $locale): AiRequest
    {
        return $this->forStory('', null, $sample, $locale);
    }

    public function forStory(string $headline, ?string $standfirst, string $text, string $locale): AiRequest
    {
        $language = self::LANGUAGES[$locale] ?? $locale;
        $data = array_filter([
            'headline' => trim($headline),
            'standfirst' => trim((string) $standfirst),
            'story' => Str::limit(trim($text), self::TEXT_LIMIT, '…'),
        ], static fn (string $value): bool => $value !== '');

        return new AiRequest(
            task: <<<TXT
                Propose metadata for the news story in the data, in {$language}.
                - seo_title: 3 search titles, each at most 60 characters, with the story's main subject and place first; no clickbait, no site name.
                - seo_description: 3 search descriptions, each at most 155 characters, saying what happened, where and why it matters.
                - standfirst: 2 standfirsts, each at most 280 characters, one or two sentences that complete the headline without repeating it.
                Use only facts from the data. Keep names, numbers and quotes exactly as written there.
                TXT,
            data: $data,
            instructions: 'You write headlines and summaries for a news site, in the style of a careful copy editor.',
            schema: static fn (JsonSchema $schema): array => [
                'seo_title' => $schema->array()->items($schema->string())->required(),
                'seo_description' => $schema->array()->items($schema->string())->required(),
                'standfirst' => $schema->array()->items($schema->string())->required(),
            ],
            demo: static fn (): array => self::fallback($headline, $text),
        );
    }

    /**
     * The proposals in an answer, cleaned: strings only, trimmed, cut to the field's length on a word, no repeats.
     *
     * @return array<string, list<string>>
     */
    public static function proposals(AiAnswer $answer): array
    {
        $proposals = [];

        foreach (self::FIELDS as $field => [$max, $count]) {
            $values = $answer->structured[$field] ?? [];
            $clean = [];

            foreach (is_array($values) ? $values : [] as $value) {
                $text = is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', strip_tags($value))) : '';

                if ($text !== '' && ! in_array($text, $clean, true)) {
                    $clean[] = mb_strlen($text) > $max ? Str::limit($text, $max - 1, '…', preserveWords: true) : $text;
                }
            }

            $proposals[$field] = array_slice($clean, 0, $count);
        }

        return $proposals;
    }

    /**
     * What a person would start from: the headline as the search title, the opening sentences as the description and
     * the standfirst. The demo provider answers with it.
     *
     * @return array<string, list<string>>
     */
    public static function fallback(string $headline, string $text): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+/u', trim((string) preg_replace('/\s+/u', ' ', $text))) ?: [];
        $opening = trim(implode(' ', array_slice($sentences, 0, 2)));
        $title = trim($headline) !== '' ? trim($headline) : (string) ($sentences[0] ?? '');

        return [
            'seo_title' => array_values(array_filter([Str::limit($title, 59, '…', preserveWords: true)])),
            'seo_description' => array_values(array_filter([Str::limit($opening, 154, '…', preserveWords: true)])),
            'standfirst' => array_values(array_filter([Str::limit($opening, 279, '…', preserveWords: true)])),
        ];
    }
}
