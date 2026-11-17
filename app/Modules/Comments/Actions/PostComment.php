<?php

declare(strict_types=1);

namespace App\Modules\Comments\Actions;

use App\Modules\Comments\Data\CommentRefused;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Comments\Settings\CommentSettings;
use App\Modules\Comments\Support\Rules;
use Illuminate\Support\Facades\DB;

/** A reader's comment or reply: judged by the rules, published or held, refused with a reason. */
final readonly class PostComment
{
    public function __construct(private Rules $rules, private CommentSettings $settings) {}

    public function handle(int $articleId, int $readerId, string $name, string $body, ?int $parentId = null): Comment
    {
        $body = self::clean($body);

        if ($body === '') {
            throw new CommentRefused('empty');
        }

        if (mb_strlen($body) > $this->settings->max_length) {
            throw new CommentRefused('too_long');
        }

        if (DB::table('comment_threads')->where('article_id', $articleId)->value('is_closed') === true) {
            throw new CommentRefused('closed');
        }

        // Replies are one level deep: a reply to a reply answers its parent.
        $parent = $parentId !== null ? Comment::query()->where('article_id', $articleId)->where('status', 'published')->find($parentId) : null;
        $parentId = $parent instanceof Comment ? ($parent->parent_id ?? $parent->id) : null;

        [$outcome, $why] = $this->rules->judge($readerId, $body);

        if ($outcome === Rules::REFUSE) {
            CommentDecision::query()->create(['reader_id' => $readerId, 'action' => 'refused', 'category' => $why, 'automated' => true, 'created_at' => now()]);

            throw new CommentRefused((string) $why);
        }

        $comment = Comment::query()->create([
            'article_id' => $articleId,
            'parent_id' => $parentId,
            'reader_id' => $readerId,
            'author_name' => $name,
            'body' => $body,
            'status' => $outcome === Rules::PUBLISH ? 'published' : 'pending',
            'held_for' => $why,
            'published_at' => $outcome === Rules::PUBLISH ? now() : null,
        ]);

        if ($outcome === Rules::HOLD) {
            CommentDecision::query()->create(['comment_id' => $comment->id, 'reader_id' => $readerId, 'action' => 'held', 'category' => $why, 'automated' => true, 'created_at' => now()]);
        }

        return $comment;
    }

    /** Plain text: no markup survives, at most two line breaks in a row. */
    public static function clean(string $body): string
    {
        $body = strip_tags(str_replace("\r\n", "\n", $body));

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $body));
    }
}
