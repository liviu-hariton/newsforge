<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Actions;

use App\Models\User;
use App\Modules\Transcripts\Jobs\TranscribeInterview;
use App\Modules\Transcripts\Models\Transcript;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Keeps an interview's audio on the private disk under a random name and queues its transcription. */
final readonly class StartTranscript
{
    public function handle(User $user, UploadedFile $audio, string $title, ?string $language, bool $speakers): Transcript
    {
        $mime = (string) $audio->getMimeType();
        $path = $audio->storeAs('transcripts/'.$user->id, Str::random(40).'.'.(Transcript::AUDIO[$mime] ?? 'mp3'), Transcript::DISK);

        $transcript = Transcript::query()->create([
            'user_id' => $user->id,
            'title' => $title,
            'language' => $language,
            'speakers' => $speakers,
            'audio_path' => (string) $path,
            'audio_mime' => $mime,
            'audio_bytes' => (int) $audio->getSize(),
        ]);

        dispatch(new TranscribeInterview($transcript->id));

        return $transcript;
    }
}
