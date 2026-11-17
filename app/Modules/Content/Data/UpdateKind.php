<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * A change after publication readers are told about (CLAUDE.md › Editorial):
 * a correction fixes an error, a clarification adds missing context, an
 * update adds new information. Typo fixes are logged revisions, not updates.
 */
enum UpdateKind: string
{
    case Correction = 'correction';
    case Clarification = 'clarification';
    case Update = 'update';

    public function label(): string
    {
        $label = __('content.update_kinds.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
