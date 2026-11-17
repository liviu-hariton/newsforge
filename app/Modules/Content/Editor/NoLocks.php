<?php

declare(strict_types=1);

namespace App\Modules\Content\Editor;

use App\Modules\Content\Contracts\EditLock;

/** Without the editorial module nobody holds a lock. */
final readonly class NoLocks implements EditLock
{
    public function holder(int $articleId): ?array
    {
        return null;
    }
}
