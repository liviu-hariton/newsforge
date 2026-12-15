<?php

declare(strict_types=1);

namespace App\Modules\Social\Panels;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\StoryData;
use App\Modules\Social\Models\SocialPost;
use App\Modules\Social\Support\SocialAccounts;
use Illuminate\Contracts\View\View;

/** Social accounts in the story editor: what went where, what will go by itself, and Post now for the rest. */
final readonly class SocialPanel implements EditorPanel
{
    public function __construct(private SocialAccounts $accounts, private Stories $stories) {}

    public function header(int $articleId, User $user): ?View
    {
        return null;
    }

    public function panel(int $articleId, User $user): ?View
    {
        $story = $this->stories->find($articleId);

        if (! $user->can(Permission::SocialPost->value) || ! $story instanceof StoryData || $this->accounts->all() === []) {
            return null;
        }

        $posts = SocialPost::query()->where('article_id', $articleId)->get()->keyBy('network');
        $rows = [];

        foreach ($this->accounts->all() as $account) {
            $post = $posts->get($account->key);
            $rows[] = [
                'key' => $account->key,
                'name' => $account->name,
                'post' => $post instanceof SocialPost ? $post : null,
                'auto' => $this->accounts->postsAutomatically($account->key, $story->locale),
            ];
        }

        return view('social.panel', [
            'articleId' => $articleId,
            'published' => $story->status === ArticleStatus::Published,
            'headline' => $story->headline,
            'rows' => $rows,
        ]);
    }

    public function forms(int $articleId, User $user): ?View
    {
        return $user->can(Permission::SocialPost->value) && $this->accounts->all() !== [] ? view('social.panel-forms', ['articleId' => $articleId]) : null;
    }
}
