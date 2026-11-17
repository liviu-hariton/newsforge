<?php

declare(strict_types=1);

namespace App\Modules\Search\Data;

enum SearchSort: string
{
    case Relevance = 'relevance';
    case Newest = 'newest';

    public function label(): string
    {
        $label = __('search.sort.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
