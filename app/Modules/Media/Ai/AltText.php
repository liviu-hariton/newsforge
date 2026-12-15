<?php

declare(strict_types=1);

namespace App\Modules\Media\Ai;

use App\Modules\Ai\Contracts\FeatureBench;
use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiImage;
use App\Modules\Ai\Data\AiRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;

/**
 * Alt text for an image in the library (PLAN › AI › Editing aids), in each language edition: the model looks at the
 * picture, with its caption and title as context. Only for providers and models that read images.
 */
final readonly class AltText implements FeatureBench
{
    public const string KEY = 'alt_text';

    public const int MAX = 250;

    public const array LANGUAGES = ['ro' => 'Romanian', 'en' => 'English', 'hu' => 'Hungarian', 'de' => 'German', 'fr' => 'French', 'uk' => 'Ukrainian', 'bg' => 'Bulgarian'];

    /** The test bench has no picture: it shows the alt text written from a caption alone. */
    public function request(string $sample, string $locale): AiRequest
    {
        return $this->build([$locale], null, ['caption' => Str::limit(trim($sample), 1000, '…')]);
    }

    /**
     * @param  list<string>  $locales
     * @param  array<string, string>  $context  caption, title
     */
    public function forImage(AiImage $image, array $locales, array $context): AiRequest
    {
        return $this->build($locales, $image, $context);
    }

    /**
     * @param  list<string>  $locales
     * @return array<string, string> locale => alt text
     */
    public static function proposals(AiAnswer $answer, array $locales): array
    {
        $proposals = [];

        foreach ($locales as $locale) {
            $value = $answer->structured[$locale] ?? null;
            $text = is_string($value) ? trim((string) preg_replace('/\s+/u', ' ', strip_tags($value))) : '';

            if ($text !== '') {
                $proposals[$locale] = Str::limit($text, self::MAX - 1, '…', preserveWords: true);
            }
        }

        return $proposals;
    }

    /**
     * @param  list<string>  $locales
     * @param  array<string, string>  $context
     */
    private function build(array $locales, ?AiImage $image, array $context): AiRequest
    {
        $languages = implode(', ', array_map(static fn (string $locale): string => $locale.' ('.(self::LANGUAGES[$locale] ?? $locale).')', $locales));
        $caption = trim($context['caption'] ?? '');

        return new AiRequest(
            task: <<<TXT
                Write alt text for the news photo, for readers who cannot see it, in each of these languages: {$languages}. One field per language code.
                - What the picture shows that matters for the story: who or what, doing what, where; at most 250 characters, one or two plain sentences.
                - Name a person only if the caption in the data names them; never guess who someone is, their age, origin or feelings.
                - Do not start with “Image of” or “Photo of”; do not repeat the caption word for word; no text the picture does not show.
                TXT,
            data: array_filter($context, static fn (string $value): bool => trim($value) !== ''),
            instructions: 'You write alt text for a newsroom’s photos, accurately and without guessing.',
            schema: static function (JsonSchema $schema) use ($locales): array {
                $fields = [];

                foreach ($locales as $locale) {
                    $fields[$locale] = $schema->string()->required();
                }

                return $fields;
            },
            demo: static fn (): array => array_fill_keys($locales, Str::limit($caption !== '' ? $caption : ($context['title'] ?? ''), self::MAX - 1, '…', preserveWords: true)),
            images: $image instanceof AiImage ? [$image] : [],
        );
    }
}
