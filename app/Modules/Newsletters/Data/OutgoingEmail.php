<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Data;

/** One e-mail to one reader, ready for an e-mail service provider. */
final readonly class OutgoingEmail
{
    /** @param array<string, string> $headers extra headers, e.g. List-Unsubscribe */
    public function __construct(
        public string $to,
        public string $subject,
        public string $html,
        public string $text,
        public string $fromName,
        public array $headers = [],
        /** Ours, to match the provider's reports back (e.g. "issue-12-sub-345"). */
        public ?string $reference = null,
    ) {}
}
