<?php

declare(strict_types=1);

namespace App\Modules\Comments\Support;

use App\Modules\Comments\Contracts\CommentThreads;
use App\Modules\Comments\Data\Thread;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Settings\CommentSettings;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\MembershipView;
use Illuminate\Support\Facades\DB;

/**
 * A story's published comments: featured first under "recommended", then
 * the most useful; one level of replies; removed comments leave a note in
 * their place when they have replies (so the conversation still reads).
 */
final readonly class Threads implements CommentThreads
{
    public function __construct(private CommentSettings $settings, private Memberships $memberships) {}

    public function thread(int $articleId, ?int $readerId, string $sort = 'recommended'): Thread
    {
        $all = Comment::query()->where('article_id', $articleId)->whereIn('status', ['published', 'removed', 'deleted'])->oldest()->get();
        $published = $all->where('status', 'published');
        $ids = $all->modelKeys();
        $reactions = [];
        $mine = [];

        foreach (DB::table('comment_reactions')->whereIn('comment_id', $ids ?: [0])->selectRaw('comment_id, kind, count(*) as total')->groupBy('comment_id', 'kind')->get() as $row) {
            if (is_object($row) && is_numeric($row->comment_id ?? null) && is_string($row->kind ?? null) && is_numeric($row->total ?? null)) {
                $reactions[(int) $row->comment_id][$row->kind] = (int) $row->total;
            }
        }

        if ($readerId !== null) {
            foreach (DB::table('comment_reactions')->whereIn('comment_id', $ids ?: [0])->where('reader_id', $readerId)->get(['comment_id', 'kind']) as $row) {
                if (is_object($row) && is_numeric($row->comment_id ?? null) && is_string($row->kind ?? null)) {
                    $mine[(int) $row->comment_id][] = $row->kind;
                }
            }
        }

        /** @var array<int, bool> $members */
        $members = [];
        $view = function (Comment $comment) use ($reactions, $mine, $readerId, &$members): array {
            if ($comment->reader_id !== null && ! array_key_exists($comment->reader_id, $members)) {
                $members[$comment->reader_id] = $this->memberships->activeFor($comment->reader_id) instanceof MembershipView;
            }

            return [
                'comment' => $comment,
                'reactions' => $reactions[$comment->id] ?? [],
                'mine' => $mine[$comment->id] ?? [],
                'member' => $comment->reader_id !== null && $members[$comment->reader_id],
                'own' => $readerId !== null && $comment->reader_id === $readerId,
                'can_edit' => $readerId !== null && $comment->reader_id === $readerId && $comment->status === 'published' && $comment->created_at->addMinutes($this->settings->edit_minutes)->isFuture(),
                'replies' => [],
            ];
        };

        $top = [];

        foreach ($all->whereNull('parent_id') as $comment) {
            $replies = $all->where('parent_id', $comment->id)->where('status', 'published')->values();

            // A removed or deleted comment shows only when its replies need the context.
            if ($comment->status !== 'published' && $replies->isEmpty()) {
                continue;
            }

            $item = $view($comment);
            $item['replies'] = array_values($replies->map($view)->all());
            $top[] = $item;
        }

        usort($top, static function (array $a, array $b) use ($sort): int {
            if ($sort === 'newest') {
                return $b['comment']->created_at <=> $a['comment']->created_at;
            }

            return [$b['comment']->is_featured, array_sum($b['reactions']), $b['comment']->created_at] <=> [$a['comment']->is_featured, array_sum($a['reactions']), $a['comment']->created_at];
        });

        return new Thread(
            comments: $top,
            count: $published->count(),
            open: DB::table('comment_threads')->where('article_id', $articleId)->value('is_closed') !== true,
            enabled: $this->settings->enabled,
            who: $this->settings->who,
            notice: $this->settings->notice,
            maxLength: $this->settings->max_length,
            waiting: $readerId !== null ? Comment::query()->where('article_id', $articleId)->where('reader_id', $readerId)->where('status', 'pending')->count() : 0,
        );
    }

    public function count(int $articleId): int
    {
        return Comment::query()->where('article_id', $articleId)->where('status', 'published')->count();
    }
}
