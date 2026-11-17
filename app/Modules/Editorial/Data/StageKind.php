<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Data;

/** What a stage means to the workflow; the newsroom names the stages itself. */
enum StageKind: string
{
    /** The reporter is writing (Filed). */
    case Writing = 'writing';
    /** An editor is working on it (Editing, copy desk, photo desk). */
    case Editing = 'editing';
    /** Waiting for the desk's sign-offs. */
    case Signoff = 'signoff';
    /** Signed off: may be published or scheduled. */
    case Ready = 'ready';

    public function label(): string
    {
        $label = __('editorial.kinds.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** The workflow badge kind (_docs/design › Tabler stage badges). */
    public function badge(): string
    {
        return match ($this) {
            self::Writing => 'draft',
            self::Editing => 'review',
            self::Signoff => 'signoff',
            self::Ready => 'ready',
        };
    }
}
