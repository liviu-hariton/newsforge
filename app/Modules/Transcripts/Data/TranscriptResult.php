<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Data;

/** What a transcription gives back: the text, its timed passages (with speakers when the model tells them apart) and the model used. */
final readonly class TranscriptResult
{
    /** @param list<array{start: float, end: float, speaker: string, text: string}> $segments */
    public function __construct(
        public string $text,
        public array $segments,
        public string $model,
    ) {}
}
