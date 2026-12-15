<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Drivers;

use App\Modules\Transcripts\Contracts\Transcriber;
use App\Modules\Transcripts\Data\TranscriptResult;
use RuntimeException;

/** For tests: hands back queued results in order and keeps what it was sent. */
final class FakeTranscriber implements Transcriber
{
    public const string KEY = 'fake';

    /** @var list<TranscriptResult|RuntimeException> */
    public static array $results = [];

    /** @var list<array{mime: string, language: string|null, speakers: bool}> */
    public static array $received = [];

    /** @param list<TranscriptResult|RuntimeException> $results */
    public static function queue(array $results): void
    {
        self::$results = $results;
        self::$received = [];
    }

    public function transcribe(string $path, string $mime, ?string $language, bool $speakers): TranscriptResult
    {
        self::$received[] = ['mime' => $mime, 'language' => $language, 'speakers' => $speakers];
        $next = array_shift(self::$results) ?? new TranscriptResult('', [], 'fake');

        if ($next instanceof RuntimeException) {
            throw $next;
        }

        return $next;
    }
}
