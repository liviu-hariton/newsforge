<?php

declare(strict_types=1);

namespace App\Modules\Comments\Data;

/** A story's comments: top-level ones with their replies, and what the reader may do. */
final readonly class Thread
{
    /** @param list<array<string, mixed>> $comments each: comment fields, `replies`, `reactions`, `mine`, `member`, `can_edit` */
    public function __construct(
        public array $comments,
        public int $count,
        public bool $open,
        public bool $enabled,
        /** members, readers: who may write */
        public string $who,
        public ?string $notice,
        public int $maxLength,
        /** The reader's own comments still waiting for a moderator. */
        public int $waiting,
    ) {}
}
