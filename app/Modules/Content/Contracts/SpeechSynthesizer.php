<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Modules\Content\Data\SpeechAudio;

/** A TextToSpeech driver: a passage of text in, spoken audio out. */
interface SpeechSynthesizer
{
    /** The longest passage sent in one request, in characters (providers cap a request at about 4,000). */
    public const int MAX_CHARS = 3_000;

    public function speak(string $text, string $locale): SpeechAudio;
}
