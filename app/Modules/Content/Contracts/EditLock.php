<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

/**
 * Who holds the editing lock of a story (the editorial module answers it).
 * Saving is refused to anyone else while a lock is held.
 */
interface EditLock
{
    /** @return array{id: int, name: string}|null the holder, or null when nobody edits it */
    public function holder(int $articleId): ?array;
}
