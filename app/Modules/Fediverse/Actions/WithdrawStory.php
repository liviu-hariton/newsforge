<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Actions;

use App\Modules\Fediverse\Jobs\Deliver;
use App\Modules\Fediverse\Models\FediversePost;
use App\Modules\Fediverse\Support\Accounts;

/** An unpublished story's post is deleted on the servers that have it, and leaves the outbox. */
final readonly class WithdrawStory
{
    public function __construct(private Accounts $accounts) {}

    public function handle(int $articleId): void
    {
        $post = FediversePost::query()->where('article_id', $articleId)->whereNull('withdrawn_at')->first();

        if ($post === null) {
            return;
        }

        $post->update(['withdrawn_at' => now()]);

        if (! $this->accounts->enabled()) {
            return;
        }

        $body = json_encode($this->accounts->delete($articleId, $post->locale), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        foreach (PostStory::inboxes($post->locale) as $inbox) {
            dispatch(new Deliver($inbox, $body, $post->locale));
        }
    }
}
