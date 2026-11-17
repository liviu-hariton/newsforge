<?php

declare(strict_types=1);

namespace App\Modules\Search\Data;

enum SearchDriver: string
{
    case Postgres = 'postgres';
    case Typesense = 'typesense';

    public function label(): string
    {
        $label = __('search.settings.drivers.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
