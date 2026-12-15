<?php

declare(strict_types=1);

namespace App\Modules\Social\Jobs;

use App\Modules\Social\Models\SocialPost;
use App\Modules\Social\Support\SocialAccounts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;

#[Tries(3)]
final class RemoveSocialPost implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $postId) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 600];
    }

    public function handle(SocialAccounts $accounts): void
    {
        $post = SocialPost::query()->find($this->postId);

        if ($post === null || $post->status !== SocialPost::POSTED || $post->remote_id === null || ! $accounts->has($post->network)) {
            return;
        }

        $accounts->network($post->network)->delete($post->remote_id);
        $post->update(['status' => SocialPost::REMOVED, 'removed_at' => now()]);
    }
}
