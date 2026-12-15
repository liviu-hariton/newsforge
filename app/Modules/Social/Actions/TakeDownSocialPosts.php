<?php

declare(strict_types=1);

namespace App\Modules\Social\Actions;

use App\Modules\Social\Jobs\RemoveSocialPost;
use App\Modules\Social\Models\SocialPost;

/** An unpublished story's posts come down from the accounts that still have it switched on; queued ones never go. */
final readonly class TakeDownSocialPosts
{
    public function handle(int $articleId): void
    {
        SocialPost::query()->where('article_id', $articleId)->where('status', SocialPost::QUEUED)->update(['status' => SocialPost::FAILED, 'error' => __('social.errors.not_live')]);

        foreach (SocialPost::query()->where('article_id', $articleId)->where('status', SocialPost::POSTED)->pluck('id') as $id) {
            if (is_numeric($id)) {
                dispatch(new RemoveSocialPost((int) $id));
            }
        }
    }
}
