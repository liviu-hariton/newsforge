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

/**
 * "Save" on a story: onto the reading list, or off it. A reader who is not
 * signed in is sent to sign in and comes back to the story.
 */
final class SaveButton extends Component
{
    public function __construct(
        public int $articleId,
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

        return view('components.save-button', [
            'signedIn' => $reader instanceof ReaderView,
            'saved' => $reader instanceof ReaderView && $this->lists->isSaved($reader->id, $this->articleId),
            'action' => $this->pages->url('saved', $locale),
            'signIn' => $this->pages->url('login', $locale).'?next='.rawurlencode(request()->getRequestUri()),
        ]);
    }
}
