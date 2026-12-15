<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Contracts;

use App\Modules\Transcripts\Data\TranscriptResult;

/** A Transcription driver: audio in, text with timed passages out. */
interface Transcriber
{
    /** @param string|null $language an ISO 639-1 code, or null to let the model tell */
    public function transcribe(string $path, string $mime, ?string $language, bool $speakers): TranscriptResult;
}
