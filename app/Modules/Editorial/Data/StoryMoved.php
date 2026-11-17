<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Data;

/** A story changed stage (notifications, the planning board). */
final readonly class StoryMoved
{
    public function __construct(
        public int $articleId,
        public ?int $fromStageId,
        public int $toStageId,
        public StageKind $kind,
        public ?int $userId,
        public bool $back,
    ) {}
}
