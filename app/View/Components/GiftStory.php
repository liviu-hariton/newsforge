<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\GiftLinks;
use App\Modules\Membership\Data\GiftAllowance;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/**
 * Under a story that is behind the paywall for someone, for a member: a gift
 * link that opens it in full for one person who is not a member (PLAN ›
 * Reader revenue). Nothing for anyone else.
 */
final class GiftStory extends Component
{
    public function __construct(
        public int $articleId,
        public bool $gated,
        public string $url,
        private readonly ReaderAccounts $readers,
        private readonly GiftLinks $gifts,
    ) {}

    #[Override]
    public function render(): View|string
    {
        $reader = $this->gated ? $this->readers->current() : null;
        $allowance = $reader instanceof ReaderView ? $this->gifts->allowance($reader->id) : null;

        if (! $reader instanceof ReaderView || ! $allowance instanceof GiftAllowance) {
            return '';
        }

        $flash = session('gift');
        $asked = is_array($flash) && ($flash['article'] ?? null) === $this->articleId;
        $token = $asked && is_string($flash['token'] ?? null) ? $flash['token'] : $this->gifts->sent($reader->id, $this->articleId);

        return view('components.gift-story', [
            'link' => $token !== null ? $this->url.'?gift='.$token : null,
            'allowance' => $allowance,
            'noneLeft' => $asked && $token === null,
        ]);
    }
}
