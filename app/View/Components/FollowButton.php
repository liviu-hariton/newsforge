<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/** "Follow" on an author's, topic's, tag's or section's page. */
final class FollowButton extends Component
{
    /** @param 'author'|'topic'|'tag'|'category' $type */
    public function __construct(
        public string $type,
        public int $id,
        public string $name,
        private readonly ReaderAccounts $accounts,
        private readonly ReaderLists $lists,
        private readonly ReaderPages $pages,
        private readonly Editions $editions,
    ) {}

    /** Saving and following live in reader accounts: no button while they are off. */
    #[Override]
    public function shouldRender(): bool
    {
        return $this->accounts->enabled();
    }

    #[Override]
    public function render(): View
    {
        $locale = $this->editions->current();
        $reader = request()->hasSession() ? $this->accounts->current() : null;

        return view('components.follow-button', [
            'signedIn' => $reader instanceof ReaderView,
            'following' => $reader instanceof ReaderView && $this->lists->isFollowing($reader->id, $this->type, $this->id),
            'action' => $this->pages->url('following', $locale),
            'signIn' => $this->pages->url('login', $locale).'?next='.rawurlencode(request()->getRequestUri()),
        ]);
    }
}
