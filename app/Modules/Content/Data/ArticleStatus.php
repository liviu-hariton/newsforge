<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/**
 * Where an article stands for readers. The newsroom's own stages (desk,
 * sign-off) come from Editorial's workflow and sit on top of these.
 */
enum ArticleStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Unpublished = 'unpublished';

    public function label(): string
    {
        $label = __('content.statuses.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** The workflow badge kind (_docs/design › Tabler). */
    public function stageKind(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::Scheduled => 'ready',
            self::Published => 'published',
            self::Unpublished => 'stopped',
        };
    }
}
