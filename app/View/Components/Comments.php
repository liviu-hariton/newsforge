<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Comments\Contracts\CommentThreads;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/** A story's comments, in the page's first HTML (mockups/PublicCommunity). */
final class Comments extends Component
{
    public function __construct(
        public int $articleId,
        private readonly CommentThreads $threads,
        private readonly ReaderAccounts $readers,
        private readonly ReaderPages $readerPages,
        private readonly Pages $pages,
        private readonly Editions $editions,
    ) {}

    #[Override]
    public function render(): View
    {
        $locale = $this->editions->current();
        $reader = request()->hasSession() ? $this->readers->current() : null;
        $sort = request()->query('comments') === 'newest' ? 'newest' : 'recommended';

        return view('comments.thread', [
            'thread' => $this->threads->thread($this->articleId, $reader?->id, $sort),
            'sort' => $sort,
            'reader' => $reader instanceof ReaderView ? $reader : null,
            // Accounts off: nobody can write, so the thread reads as closed.
            'signIn' => $this->readers->enabled() ? $this->readerPages->url('login', $locale).'?next='.rawurlencode(request()->getRequestUri()) : null,
            'rules' => $this->pages->trustLinks($locale)['community_rules']['url'] ?? null,
            'articleId' => $this->articleId,
        ]);
    }
}
