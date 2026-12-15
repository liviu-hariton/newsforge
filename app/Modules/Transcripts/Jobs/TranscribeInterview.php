<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Jobs;

use App\Modules\Transcripts\Actions\TranscribeAudio;
use App\Modules\Transcripts\Models\Transcript;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/** One interview's transcription, in the background: an hour of audio takes the provider several minutes. */
#[Timeout(660)]
#[Tries(1)]
final class TranscribeInterview implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $transcriptId) {}

    public function handle(TranscribeAudio $transcribe): void
    {
        $transcript = Transcript::query()->find($this->transcriptId);

        if ($transcript instanceof Transcript && $transcript->status === Transcript::QUEUED) {
            $transcribe->handle($transcript);
        }
    }

    public function failed(?Throwable $error): void
    {
        $transcript = Transcript::query()->find($this->transcriptId);

        if ($transcript instanceof Transcript && $transcript->isWorking()) {
            resolve(TranscribeAudio::class)->fail($transcript, 'unexpected');
        }
    }
}
