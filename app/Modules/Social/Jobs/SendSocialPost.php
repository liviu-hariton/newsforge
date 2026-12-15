<?php

declare(strict_types=1);

namespace App\Modules\Social\Jobs;

use App\Modules\Social\Actions\SendToNetwork;
use App\Modules\Social\Models\SocialPost;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;

/** Tried once: a network that timed out may have posted, and a second try could post twice. The editor retries. */
#[Tries(1)]
final class SendSocialPost implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $postId) {}

    public function handle(SendToNetwork $send): void
    {
        $post = SocialPost::query()->find($this->postId);

        if ($post !== null) {
            $send->handle($post);
        }
    }
}
