<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Data\MediaTopic;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** The IPTC Media Topics as a <datalist>, for inputs that pick one by typing. */
final class MediaTopicList extends Component
{
    public function __construct(private readonly MediaTopics $topics, public string $id = 'media-topics') {}

    public function render(): View
    {
        return view('components.media-topic-list', [
            'options' => array_map(static fn (MediaTopic $topic): array => ['value' => $topic->qcode().' '.$topic->label, 'path' => $topic->path], $this->topics->all()),
        ]);
    }
}
