<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Actions;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Transcripts\Contracts\Transcriber;
use App\Modules\Transcripts\Models\Transcript;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Sends a transcript's audio to the newsroom's Transcription integration and keeps the text. Only the audio leaves:
 * no title, no name. A failure keeps the audio, so the reporter can try again.
 */
final readonly class TranscribeAudio
{
    public function __construct(private Drivers $drivers) {}

    public function handle(Transcript $transcript): void
    {
        $driver = $this->drivers->default(DriverFamily::Transcription);

        if (! $driver instanceof DriverDefinition) {
            $this->fail($transcript, 'no_driver');

            return;
        }

        if (! $transcript->hasAudio() || ! Storage::disk(Transcript::DISK)->exists((string) $transcript->audio_path)) {
            $this->fail($transcript, 'no_audio');

            return;
        }

        $transcript->forceFill(['status' => Transcript::RUNNING, 'reason' => null, 'provider' => $driver->key])->save();

        try {
            $result = $this->drivers->make(DriverFamily::Transcription, $driver->key, Transcriber::class)
                ->transcribe(Storage::disk(Transcript::DISK)->path((string) $transcript->audio_path), (string) $transcript->audio_mime, $transcript->language, $transcript->speakers);
        } catch (Throwable $error) {
            // The provider's message may quote the request; only its class goes to the log.
            Log::warning('Transcription failed', ['transcript' => $transcript->id, 'driver' => $driver->key, 'error' => $error::class]);
            $this->fail($transcript, 'provider');

            return;
        }

        $transcript->forceFill([
            'status' => Transcript::DONE,
            'model' => mb_substr($result->model, 0, 120),
            'text' => $result->text,
            'segments' => $result->segments,
        ])->save();
    }

    public function fail(Transcript $transcript, string $reason): void
    {
        $transcript->forceFill(['status' => Transcript::FAILED, 'reason' => $reason])->save();
    }
}
