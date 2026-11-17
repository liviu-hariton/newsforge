<?php

declare(strict_types=1);

namespace App\Modules\Planning\Data;

enum ItemFormat: string
{
    case Text = 'text';
    case Photo = 'photo';
    case Video = 'video';
    case Graphic = 'graphic';
    case Live = 'live';

    public function label(): string
    {
        $label = __('planning.formats.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    public function icon(): string
    {
        return match ($this) {
            self::Text => 'file-text',
            self::Photo => 'photo',
            self::Video => 'player-play',
            self::Graphic => 'chart-bar',
            self::Live => 'broadcast',
        };
    }
}
