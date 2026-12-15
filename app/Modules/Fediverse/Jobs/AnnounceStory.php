<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Jobs;

use App\Modules\Fediverse\Actions\PostStory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class AnnounceStory implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $articleId) {}

    public function handle(PostStory $post): void
    {
        $post->handle($this->articleId);
    }
}
