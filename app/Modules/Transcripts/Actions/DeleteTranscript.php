<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Actions;

use App\Modules\Transcripts\Models\Transcript;
use Illuminate\Support\Facades\Storage;

/** Deletes a transcript with its audio. */
final readonly class DeleteTranscript
{
    public function handle(Transcript $transcript): void
    {
        $this->deleteAudio($transcript);
        $transcript->delete();
    }

    /** The audio goes, the text stays: what the prune does after the retention period. */
    public function deleteAudio(Transcript $transcript): void
    {
        if ($transcript->audio_path !== null) {
            Storage::disk(Transcript::DISK)->delete($transcript->audio_path);
        }

        if ($transcript->exists) {
            $transcript->forceFill(['audio_deleted_at' => now()])->save();
        }
    }
}
