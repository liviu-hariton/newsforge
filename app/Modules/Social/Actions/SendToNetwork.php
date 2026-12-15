<?php

declare(strict_types=1);

namespace App\Modules\Social\Actions;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Social\Data\SocialMessage;
use App\Modules\Social\Models\SocialPost;
use App\Modules\Social\Support\SocialAccounts;
use Illuminate\Support\Str;
use Throwable;

/** Sends a queued post: only while the story is live and the account switched on; the network's reason is kept. */
final readonly class SendToNetwork
{
    public function __construct(private Articles $articles, private SocialAccounts $accounts) {}

    public function handle(SocialPost $post): void
    {
        if ($post->status !== SocialPost::QUEUED) {
            return;
        }

        $article = $this->articles->find($post->article_id);

        if (! $article instanceof ArticleSummary || ! $this->accounts->has($post->network)) {
            $post->update(['status' => SocialPost::FAILED, 'error' => (string) __($article instanceof ArticleSummary ? 'social.errors.account_off' : 'social.errors.not_live')]);

            return;
        }

        try {
            $receipt = $this->accounts->network($post->network)->post(new SocialMessage($post->text, $article->url, $article->headline, $article->standfirst, $article->locale));
        } catch (Throwable $exception) {
            $post->update(['status' => SocialPost::FAILED, 'error' => Str::limit($exception->getMessage(), 490)]);
            report($exception);

            return;
        }

        // The address comes from the network's answer: only an https link is kept, for the editor to open.
        $url = $receipt->url !== null && parse_url($receipt->url, PHP_URL_SCHEME) === 'https' ? mb_substr($receipt->url, 0, 500) : null;
        $post->update(['status' => SocialPost::POSTED, 'remote_id' => mb_substr($receipt->id, 0, 191), 'remote_url' => $url, 'posted_at' => now(), 'error' => null]);
    }
}
