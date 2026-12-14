<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * The kinds of outside service a newsroom connects through drivers (PLAN ›
 * Architecture). Search and storage have their own settings screens; every
 * other integration is a driver of one of these families.
 */
enum DriverFamily: string
{
    case Mail = 'mail';
    case Payment = 'payment';
    case Invoice = 'invoice';
    case Push = 'push';
    case Ai = 'ai';
    case TextToSpeech = 'tts';
    case Transcription = 'transcription';
    case WireIngest = 'wire';
    case Ads = 'ads';
    case Social = 'social';
    /** Staff alerts in the newsroom's Slack or Microsoft Teams channel. */
    case Chat = 'chat';
    /** Readers signing in with Google, Facebook or X (Audience module). */
    case SignIn = 'signin';

    public function label(): string
    {
        $label = __('platform.integrations.families.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /** The route pattern for `{family}`. */
    public static function pattern(): string
    {
        return implode('|', array_map(static fn (self $family): string => $family->value, self::cases()));
    }
}
