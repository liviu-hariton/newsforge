<?php

declare(strict_types=1);

namespace App\Modules\Comments\Actions;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Comments\Notifications\StatementOfReasons;
use Illuminate\Support\Facades\Notification;

/**
 * A moderator's decision on a comment, always logged. A removal tells the
 * author why, with the ground and how to contest it (DSA Art. 17).
 */
final readonly class Moderate
{
    public function __construct(private ReaderAccounts $readers) {}

    public function approve(Comment $comment, ?int $userId): void
    {
        $comment->update(['status' => 'published', 'held_for' => null, 'published_at' => $comment->published_at ?? now()]);
        $this->log($comment, 'published', $userId);
    }

    /** @param 'terms'|'illegal' $ground */
    public function remove(Comment $comment, string $ground, string $category, ?string $explanation, ?int $userId, string $source = 'own', ?int $reportId = null): CommentDecision
    {
        $comment->update(['status' => 'removed', 'is_featured' => false]);
        $decision = $this->log($comment, 'removed', $userId, $ground, $category, $explanation, $source, $reportId);
        $reader = $comment->reader_id !== null ? $this->readers->find($comment->reader_id) : null;

        if ($reader instanceof ReaderView) {
            Notification::route('mail', $reader->email)->notify(new StatementOfReasons($decision->id, $comment->body, $ground, $category, $explanation, $reader->locale));
            $decision->update(['notified_at' => now()]);
        }

        return $decision;
    }

    public function restore(Comment $comment, ?int $userId): void
    {
        $comment->update(['status' => 'published', 'published_at' => $comment->published_at ?? now()]);
        $this->log($comment, 'restored', $userId);
    }

    public function feature(Comment $comment, bool $featured, ?int $userId): void
    {
        $comment->update(['is_featured' => $featured]);
        $this->log($comment, $featured ? 'featured' : 'unfeatured', $userId);
    }

    private function log(Comment $comment, string $action, ?int $userId, ?string $ground = null, ?string $category = null, ?string $explanation = null, string $source = 'own', ?int $reportId = null): CommentDecision
    {
        return CommentDecision::query()->create([
            'comment_id' => $comment->id,
            'reader_id' => $comment->reader_id,
            'action' => $action,
            'ground' => $ground,
            'category' => $category,
            'explanation' => $explanation,
            'automated' => false,
            'source' => $source,
            'report_id' => $reportId,
            'user_id' => $userId,
            'created_at' => now(),
        ]);
    }
}
