<?php

declare(strict_types=1);

namespace App\Modules\Audience\Contracts;

/**
 * What a reader keeps: the reading list, what they follow (authors, topics,
 * tags, sections) and, only when they turned it on, what they read.
 */
interface ReaderLists
{
    public const array FOLLOWABLE = ['author', 'topic', 'tag', 'category'];

    public function isSaved(int $readerId, int $articleId): bool;

    public function save(int $readerId, int $articleId): void;

    public function unsave(int $readerId, int $articleId): void;

    /** @return list<int> article ids, newest saved first */
    public function saved(int $readerId, int $limit = 50, int $offset = 0): array;

    public function savedCount(int $readerId): int;

    public function isFollowing(int $readerId, string $type, int $id): bool;

    public function follow(int $readerId, string $type, int $id): void;

    public function unfollow(int $readerId, string $type, int $id): void;

    /** @return array{author: list<int>, topic: list<int>, tag: list<int>, category: list<int>} */
    public function follows(int $readerId): array;

    /**
     * The readers who follow any of these, for alerts about a new story.
     *
     * @param  array<string, list<int>>  $followed  type (author, topic, tag, category) => ids
     * @return list<int> reader ids
     */
    public function followers(array $followed): array;

    /** Keeps the story in the reader's history, only when they turned history on. */
    public function recordRead(int $readerId, int $articleId): void;

    /** @return list<int> article ids, last read first */
    public function history(int $readerId, int $limit = 50): array;

    public function clearHistory(int $readerId): void;
}
