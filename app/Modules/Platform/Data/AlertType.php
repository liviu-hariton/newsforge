<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * The kinds of staff notification (PLAN › Staff notifications). In-app is
 * always on; e-mail and browser alerts follow each person's choice, with
 * these defaults.
 */
enum AlertType: string
{
    case Assigned = 'assigned';
    case SignoffRequested = 'signoff_requested';
    case SentBack = 'sent_back';
    case Ready = 'ready';
    case EditingTaken = 'editing_taken';
    /** An AI feature used most of its monthly budget (Settings → AI). */
    case AiBudget = 'ai_budget';

    public function label(): string
    {
        $label = __('platform.alerts.types.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** The neutral name, for a channel many people read (team chat). */
    public function channelLabel(): string
    {
        $label = __('platform.chat.types.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    public function mailByDefault(): bool
    {
        return in_array($this, [self::Assigned, self::SignoffRequested, self::SentBack, self::AiBudget], true);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Assigned => 'calendar-event',
            self::SignoffRequested => 'shield-check',
            self::SentBack => 'arrow-back-up',
            self::Ready => 'circle-check',
            self::EditingTaken => 'pencil',
            self::AiBudget => 'coins',
        };
    }
}
