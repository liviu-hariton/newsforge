<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * The parts of the admin sidebar, in the order they are shown. Each follows a
 * kind of work, not a module: a group's entries may come from many modules.
 */
enum MenuGroup: string
{
    /** Above the groups, without a heading: the dashboard. */
    case Top = 'top';
    /** Getting a story from an idea or a source to published. */
    case Newsroom = 'newsroom';
    /** What readers find on the site around the stories, and how it is arranged. */
    case Site = 'site';
    /** What readers send, say and vote. */
    case Community = 'community';
    /** Who reads, and what pays for the newsroom. */
    case Readership = 'readership';
    /** Below the groups, without a heading: settings. */
    case Bottom = 'bottom';

    /** The heading; null for the entries that stand on their own. */
    public function label(): ?string
    {
        if ($this === self::Top || $this === self::Bottom) {
            return null;
        }

        $label = __('platform.menu.groups.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    public function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
