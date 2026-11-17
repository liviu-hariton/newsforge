<?php

declare(strict_types=1);

namespace App\Modules\Ads\Data;

/** The named places in the theme where an ad can appear. */
enum AdSlot: string
{
    /** After the story's text, before the comments. */
    case Article = 'article';

    /** On the home and section fronts, before the list of stories. */
    case Front = 'front';

    /**
     * The sizes an ad server may fill it with.
     *
     * @return list<array{0: int, 1: int}>
     */
    public function sizes(): array
    {
        return match ($this) {
            self::Article => [[300, 250], [336, 280]],
            self::Front => [[728, 90], [300, 250]],
        };
    }
}
