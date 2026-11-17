<?php

declare(strict_types=1);

namespace App\Modules\Membership\Data;

/** A prompt to show at the end of a story. */
final readonly class PromptView
{
    public function __construct(
        public int $id,
        /** membership, donate, newsletter, register */
        public string $kind,
        public string $headline,
        public ?string $text,
        public string $button,
        /** Through the click counter to the right page. */
        public string $url,
        /** A newsletter prompt subscribes right there, to this list. */
        public ?int $newsletterListId = null,
    ) {}
}
