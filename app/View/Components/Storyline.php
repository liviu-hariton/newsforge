<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Storylines\Contracts\Storylines;
use App\Modules\Storylines\Data\StorylineBox;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** On a story page: the developing story it is part of, with the latest other stories and a link to the timeline. */
final class Storyline extends Component
{
    public ?StorylineBox $box;

    public function __construct(public int $articleId, Storylines $storylines)
    {
        $this->box = $storylines->forArticle($articleId);
    }

    public function shouldRender(): bool
    {
        return $this->box instanceof StorylineBox;
    }

    public function render(): View
    {
        return view('components.storyline');
    }
}
