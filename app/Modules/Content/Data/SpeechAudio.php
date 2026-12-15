<?php

declare(strict_types=1);

namespace App\Modules\Content\Data;

/** Spoken audio from a TextToSpeech driver, with the model and voice that made it. */
final readonly class SpeechAudio
{
    public function __construct(
        public string $bytes,
        public string $mime,
        public string $model,
        public string $voice = '',
    ) {}
}
