<?php

declare(strict_types=1);

namespace App\Modules\Ai\Data;

use App\Modules\Ai\Contracts\FeatureBench;

/** One AI feature a module offers: its key, its texts (lang keys), the kind of model it suits and its test bench. */
final readonly class AiFeatureDefinition
{
    public const string QUICK = 'quick';

    public const string WRITING = 'writing';

    /** @param class-string<FeatureBench>|null $bench */
    public function __construct(
        public string $key,
        public string $label,
        public string $help,
        /** 'quick' for short tasks (titles, tags, alt text), 'writing' for text people read. */
        public string $tier = self::WRITING,
        public ?string $bench = null,
        public int $order = 50,
        /** Lang group naming the fields of a structured answer, for the test bench (e.g. "content.ai.fields"). */
        public ?string $answerLabels = null,
    ) {}

    /** The name of a field in a structured answer, for the test bench. */
    public function answerLabel(string $field): string
    {
        $key = $this->answerLabels.'.'.$field;

        return $this->answerLabels !== null && trans()->has($key) && is_string(__($key)) ? __($key) : $field;
    }

    public function label(): string
    {
        $text = __($this->label);

        return is_string($text) ? $text : $this->key;
    }

    public function help(): string
    {
        $text = __($this->help);

        return is_string($text) ? $text : '';
    }
}
