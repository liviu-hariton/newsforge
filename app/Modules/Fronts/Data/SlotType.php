<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Data;

/**
 * The kinds of section a front is built from (mockups/PublicFront).
 */
enum SlotType: string
{
    /** Hero, secondary stories and the timestamped latest rail. */
    case Lead = 'lead';
    /** A grid of story cards with images. */
    case Grid = 'grid';
    /** Headlines with their time, newest first. */
    case Latest = 'latest';
    /** Opinion pieces with their authors. */
    case Opinion = 'opinion';
    /** One section: a lead story, headlines and a link to the section (3 + 2 + 1). */
    case Category = 'category';
    /** A series or topic in order. */
    case Series = 'series';
    /** The most read stories (from Analytics). */
    case MostRead = 'most_read';

    public function label(): string
    {
        $label = __('fronts.slots.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** How many stories the slot shows by default. */
    public function defaultCount(): int
    {
        return match ($this) {
            self::Lead => 5,
            self::Grid => 6,
            self::Latest => 8,
            self::Opinion => 4,
            self::Category => 6,
            self::Series => 4,
            self::MostRead => 5,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
