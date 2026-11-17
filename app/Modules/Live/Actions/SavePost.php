<?php

declare(strict_types=1);

namespace App\Modules\Live\Actions;

use App\Modules\Live\Events\LivePostPublished;
use App\Modules\Live\Models\Post;
use Illuminate\Support\Facades\DB;

/**
 * Posts in a live story, or edits a post (marked as edited). Pinning a post
 * unpins the others: one pinned post at a time.
 *
 * @phpstan-type PostInput array{headline: ?string, body: string, flag: ?string, is_key: bool, is_pinned: bool, byline: ?string}
 */
final readonly class SavePost
{
    /** @param PostInput $data */
    public function handle(Post $post, int $articleId, array $data, int $userId): Post
    {
        $post = DB::transaction(static function () use ($post, $articleId, $data, $userId): Post {
            $creating = ! $post->exists;
            $post->fill([
                'headline' => $data['headline'] !== null && trim($data['headline']) !== '' ? trim($data['headline']) : null,
                'body' => trim($data['body']),
                'flag' => $data['flag'],
                'is_key' => $data['is_key'],
                'is_pinned' => $data['is_pinned'],
                'byline' => $data['byline'] !== null && trim($data['byline']) !== '' ? trim($data['byline']) : null,
            ]);

            if ($creating) {
                $post->article_id = $articleId;
                $post->user_id = $userId;
                $post->published_at = now()->toImmutable();
            } elseif ($post->isDirty(['headline', 'body', 'flag'])) {
                $post->edited_at = now()->toImmutable();
            }

            $post->save();

            if ($post->is_pinned) {
                Post::query()->where('article_id', $articleId)->whereKeyNot($post->id)->update(['is_pinned' => false]);
            }

            return $post;
        });

        // event() sends at once (ShouldBroadcastNow), inside rescue: a Reverb that is down cannot break posting.
        rescue(static fn (): ?array => event(new LivePostPublished($articleId, $post->id)), report: false);

        return $post;
    }
}
