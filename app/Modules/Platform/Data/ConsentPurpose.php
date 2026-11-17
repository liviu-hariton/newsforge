<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

use Closure;

/** A reason to ask for consent: a key, its wording, and whether anything uses it now. */
final readonly class ConsentPurpose
{
    /** @param Closure(): bool $inUse */
    public function __construct(
        public string $key,
        /** Translation keys: the short label and the sentence that explains it. */
        public string $label,
        public string $help,
        public Closure $inUse,
        public int $order = 50,
    ) {}
}
