<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Actions;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Fediverse\Jobs\Deliver;
use App\Modules\Fediverse\Models\FediverseFollower;
use App\Modules\Fediverse\Models\FediversePost;
use App\Modules\Fediverse\Support\Accounts;
use Illuminate\Database\UniqueConstraintViolationException;

/** A newly published story goes out to its edition's followers, once (one post per server, to its shared inbox). */
final readonly class PostStory
{
    public function __construct(private Articles $articles, private Accounts $accounts) {}

    public function handle(int $articleId): void
    {
        $article = $this->articles->find($articleId);

        if (! $this->accounts->enabled() || ! $article instanceof ArticleSummary || FediversePost::query()->where('article_id', $articleId)->exists()) {
            return;
        }

        try {
            FediversePost::query()->create(['article_id' => $articleId, 'locale' => $article->locale]);
        } catch (UniqueConstraintViolationException) {
            return;
        }

        $body = json_encode($this->accounts->create($article), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        foreach (self::inboxes($article->locale) as $inbox) {
            dispatch(new Deliver($inbox, $body, $article->locale));
        }
    }

    /** @return list<string> one inbox per server */
    public static function inboxes(string $locale): array
    {
        $inboxes = [];

        foreach (FediverseFollower::query()->where('locale', $locale)->cursor() as $follower) {
            $inboxes[$follower->deliveryInbox()] = true;
        }

        return array_keys($inboxes);
    }
}
