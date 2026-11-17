<?php

declare(strict_types=1);

namespace App\Modules\Planning\Data;

/** Someone was given a story or a photo assignment (staff notifications). */
final readonly class ItemAssigned
{
    public function __construct(
        public int $itemId,
        public int $userId,
        /** 'story' or 'photo' */
        public string $role,
        public ?int $byUserId,
    ) {}
}
