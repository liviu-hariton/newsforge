<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Models\User;
use App\Modules\Content\Data\StoryData;

/** Stories in any status, for the newsroom modules. */
interface Stories
{
    public function find(int $id): ?StoryData;

    /**
     * @param  list<int>  $ids
     * @return array<int, StoryData> keyed by id
     */
    public function many(array $ids): array;

    /**
     * Not yet published, most recently changed first (drafts and scheduled).
     *
     * @return list<StoryData>
     */
    public function unpublished(int $limit = 200): array;

    /**
     * Starts a draft (planning: "start the story"), bylined to the writer's
     * author record when they have one.
     */
    public function start(string $headline, ?string $standfirst, string $locale, int $createdBy, ?int $writerUserId): int;

    /**
     * Gives the story another headline and nothing else (a headline test's
     * winner): same address, a revision and a logged edit, no public update
     * note. False when the story does not exist.
     */
    public function retitle(int $id, string $headline, int $userId, string $reason): bool;

    /** Whether the user may change the story (Content's editing rules). */
    public function canEdit(User $user, int $id): bool;
}
