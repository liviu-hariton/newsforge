<?php

declare(strict_types=1);

namespace App\Modules\Social\Data;

/** What goes out: the newsroom's text (the headline unless an editor wrote one) and the story's card. */
final readonly class SocialMessage
{
    public function __construct(
        public string $text,
        public string $url,
        public string $headline,
        public ?string $standfirst,
        public string $locale,
    ) {}

    /** The text cut to a network's length, on a word, with an ellipsis. */
    public function textWithin(int $characters): string
    {
        if (mb_strlen($this->text) <= $characters) {
            return $this->text;
        }

        $cut = mb_substr($this->text, 0, $characters - 1);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space !== false && $space > $characters / 2 ? mb_substr($cut, 0, $space) : $cut, ' ,.;:-').'…';
    }
}
