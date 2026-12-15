<?php

declare(strict_types=1);

namespace App\Modules\Push\Jobs;

use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Content\Data\StoryData;
use App\Modules\Push\Actions\SendAlert;
use App\Modules\Push\Data\PushMessage;
use App\Modules\Push\Models\PushSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\DB;

/**
 * A newly published story, to readers who follow its author, topic, tag or section and asked for alerts about what
 * they follow. Once per story; at most one such alert every 15 minutes per browser, so a busy hour is not a barrage.
 */
#[Timeout(600)]
#[Tries(1)]
final class SendStoryAlerts implements ShouldQueue
{
    use Queueable;

    public const int QUIET_MINUTES = 15;

    public function __construct(public int $articleId) {}

    public function handle(Articles $articles, Stories $stories, ReaderLists $lists, SendAlert $send): void
    {
        $article = $articles->find($this->articleId);
        $story = $stories->find($this->articleId);

        // Only once per story, even if it is unpublished and published again.
        if (! $article instanceof ArticleSummary || ! $story instanceof StoryData || DB::table('push_story_alerts')->insertOrIgnore(['article_id' => $this->articleId, 'created_at' => now()]) === 0) {
            return;
        }

        $readers = $lists->followers([
            'author' => array_column($article->authors, 'id'),
            'topic' => $story->topicIds,
            'tag' => $article->tagIds,
            'category' => $article->categoryId !== null ? [$article->categoryId] : [],
        ]);

        if ($readers === []) {
            return;
        }

        $ids = PushSubscription::query()->whereIn('reader_id', $readers)->where('follows', true)->where('locale', $article->locale)
            ->where(static function (Builder $query): void {
                $query->whereNull('last_sent_at')->orWhere('last_sent_at', '<', now()->subMinutes(self::QUIET_MINUTES));
            })->pluck('id');
        $list = [];

        foreach ($ids as $id) {
            if (is_numeric($id)) {
                $list[] = (int) $id;
            }
        }

        $sent = $send->handle($list, new PushMessage($article->headline, (string) $article->standfirst, $article->url, 'story-'.$article->id));
        DB::table('push_story_alerts')->where('article_id', $this->articleId)->update(['sent' => $sent]);
    }
}
