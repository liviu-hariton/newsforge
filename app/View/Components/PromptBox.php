<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Membership\Contracts\Prompts;
use App\Modules\Newsletters\Contracts\NewsletterPages;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/** The ask at the end of a story the reader read in full (never on top of it). */
final class PromptBox extends Component
{
    public function __construct(
        public ?int $categoryId,
        private readonly Prompts $prompts,
        private readonly NewsletterPages $newsletters,
        private readonly Editions $editions,
    ) {}

    #[Override]
    public function shouldRender(): bool
    {
        return request()->hasSession();
    }

    #[Override]
    public function render(): View
    {
        $locale = $this->editions->current();

        return view('components.prompt-box', [
            'prompt' => $this->prompts->pick(request(), $locale, $this->categoryId),
            'newsletterAction' => $this->newsletters->url($locale),
        ]);
    }
}
