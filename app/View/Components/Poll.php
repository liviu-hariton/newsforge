<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Engagement\Contracts\Polls;
use App\Modules\Engagement\Data\PollView;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/** A poll inside a story, in the page's first HTML; works without JavaScript (mockups/PublicCommunity). */
final class Poll extends Component
{
    public function __construct(
        public int $id,
        private readonly Polls $polls,
        private readonly ReaderAccounts $readers,
        private readonly ReaderPages $readerPages,
        private readonly Editions $editions,
    ) {}

    #[Override]
    public function shouldRender(): bool
    {
        return $this->id > 0;
    }

    #[Override]
    public function render(): View|string
    {
        $reader = request()->hasSession() ? $this->readers->current() : null;
        $poll = $this->polls->view($this->id, $reader?->id);

        if (! $poll instanceof PollView) {
            return '';
        }

        return view('engagement.poll', [
            'poll' => $poll,
            'reader' => $reader instanceof ReaderView ? $reader : null,
            'return' => request()->getRequestUri(),
            // Votes need a reader account: with accounts off the poll shows its choices and nothing to sign in to.
            'signIn' => $this->readers->enabled() ? $this->readerPages->url('login', $this->editions->current()).'?next='.rawurlencode(request()->getRequestUri()) : null,
            'status' => session('poll_status.'.$this->id),
        ]);
    }
}
