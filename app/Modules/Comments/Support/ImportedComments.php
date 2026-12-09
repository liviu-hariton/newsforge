<?php

declare(strict_types=1);

namespace App\Modules\Comments\Support;

use App\Modules\Comments\Actions\PostComment;
use App\Modules\Comments\Contracts\CommentImport;
use App\Modules\Comments\Models\Comment;
use Carbon\CarbonImmutable;

final readonly class ImportedComments implements CommentImport
{
    public function comment(int $articleId, ?int $parentId, string $authorName, string $body, CarbonImmutable $at, bool $approved): int
    {
        $parent = $parentId === null ? null : Comment::query()->find($parentId);

        // One level of replies: a reply to a reply answers the thread's first comment.
        while ($parent instanceof Comment && $parent->parent_id !== null) {
            $parent = Comment::query()->find($parent->parent_id);
        }

        $comment = new Comment([
            'article_id' => $articleId,
            'parent_id' => $parent instanceof Comment && $parent->article_id === $articleId ? $parent->id : null,
            'author_name' => mb_substr(trim(strip_tags($authorName)), 0, 120) ?: 'Anonim',
            'body' => mb_substr(PostComment::clean(html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, 10000),
            'status' => $approved ? 'published' : 'pending',
            'held_for' => $approved ? null : 'premoderation',
            'published_at' => $approved ? $at : null,
        ]);
        $comment->setCreatedAt($at)->setUpdatedAt($at)->save();

        return $comment->id;
    }
}
