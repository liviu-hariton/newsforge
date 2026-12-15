<?php

declare(strict_types=1);

namespace App\Modules\Social\Actions;

use App\Modules\Social\Jobs\SendSocialPost;
use App\Modules\Social\Models\SocialPost;
use Illuminate\Database\UniqueConstraintViolationException;

/** A story goes to one account: once. A post that failed can be sent again; one that went out cannot be sent twice. */
final readonly class QueueSocialPost
{
    /** @return SocialPost|null null when the story is already posted (or being posted) there */
    public function handle(int $articleId, string $network, string $text, ?int $userId = null): ?SocialPost
    {
        $post = SocialPost::query()->where('article_id', $articleId)->where('network', $network)->first();

        if ($post !== null && $post->status !== SocialPost::FAILED) {
            return null;
        }

        try {
            $post ??= SocialPost::query()->create(['article_id' => $articleId, 'network' => $network, 'status' => SocialPost::QUEUED, 'text' => $text, 'user_id' => $userId]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        $post->update(['status' => SocialPost::QUEUED, 'text' => $text, 'error' => null, 'user_id' => $userId]);
        dispatch(new SendSocialPost($post->id));

        return $post;
    }
}
