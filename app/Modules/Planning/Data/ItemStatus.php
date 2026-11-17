<?php

declare(strict_types=1);

namespace App\Modules\Planning\Data;

/**
 * Where a planning item stands before it is a story. Once started, the
 * story's workflow stage tells the rest.
 */
enum ItemStatus: string
{
    case Idea = 'idea';
    case Assigned = 'assigned';
    case Started = 'started';
    case Spiked = 'spiked';

    public function label(): string
    {
        $label = __('planning.statuses.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
