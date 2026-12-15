<?php

declare(strict_types=1);

namespace App\Modules\Content\Audio;

use App\Modules\Content\Contracts\SpeechSynthesizer;
use App\Modules\Content\Data\SpeechAudio;
use RuntimeException;

/** For tests: keeps the passages it was sent, and fails when told to. */
final class FakeSpeaker implements SpeechSynthesizer
{
    public const string KEY = 'fake';

    /** @var list<array{text: string, locale: string}> */
    public static array $received = [];

    public static bool $fail = false;

    public static function reset(): void
    {
        self::$received = [];
        self::$fail = false;
    }

    public function speak(string $text, string $locale): SpeechAudio
    {
        if (self::$fail) {
            throw new RuntimeException('refused');
        }

        self::$received[] = ['text' => $text, 'locale' => $locale];

        return new SpeechAudio("\xFF\xF3".'mp3:'.mb_strlen($text), 'audio/mpeg', 'tts-test', 'alloy');
    }
}
