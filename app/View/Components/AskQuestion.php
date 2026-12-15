<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Engagement\Settings\QuestionSettings;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Override;

/** The short "what do you still want to know?" form at the end of a story. */
final class AskQuestion extends Component
{
    public function __construct(public int $articleId, private readonly QuestionSettings $settings) {}

    #[Override]
    public function shouldRender(): bool
    {
        return $this->settings->enabled && $this->settings->on_stories && request()->hasSession();
    }

    #[Override]
    public function render(): View
    {
        return view('components.ask-question', ['sent' => session('question_sent') === true]);
    }
}
