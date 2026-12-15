<?php

declare(strict_types=1);

namespace App\Modules\Social\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Social\Actions\QueueSocialPost;
use App\Modules\Social\Models\SocialPost;
use App\Modules\Social\Support\SocialAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Post now, from the story editor: a published story, to one switched-on account, with the editor's text. */
final readonly class SocialPostController
{
    public function __construct(private SocialAccounts $accounts, private Articles $articles) {}

    public function store(Request $request, int $article, QueueSocialPost $queue): RedirectResponse
    {
        $keys = [];

        foreach ($this->accounts->all() as $account) {
            $keys[] = $account->key;
        }

        $request->validate([
            'network' => ['required', 'string', Rule::in($keys)],
            'social_text' => ['nullable', 'string', 'max:500'],
        ]);
        $summary = $this->articles->find($article);
        abort_if(! $summary instanceof ArticleSummary, 404);

        $text = $request->string('social_text')->trim()->toString();
        $user = $request->user();
        $post = $queue->handle($article, $request->string('network')->toString(), $text !== '' ? $text : $summary->headline, $user instanceof User ? $user->id : null);

        return back()->with('status', $post instanceof SocialPost ? __('social.panel.queued') : __('social.panel.already'));
    }
}
