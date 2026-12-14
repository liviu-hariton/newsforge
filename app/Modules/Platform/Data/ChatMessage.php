<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/** One alert for the newsroom's chat channel, already in the newsroom's language. */
final readonly class ChatMessage
{
    public function __construct(
        /** What kind of alert, e.g. "Sign-off requested". */
        public string $label,
        public string $title,
        public ?string $body,
        /** Absolute address of the thing to open. */
        public string $url,
        public ?string $by = null,
    ) {}
}
