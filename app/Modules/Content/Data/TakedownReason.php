<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/** Why a story was taken down for legal reasons. */
enum TakedownReason: string
{
    case CourtOrder = 'court_order';
    case Defamation = 'defamation';
    case Privacy = 'privacy';
    case Copyright = 'copyright';
    case Other = 'other';

    public function label(): string
    {
        $label = __('content.takedown.reasons.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
