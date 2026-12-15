<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Console;

use App\Modules\Transcripts\Actions\DeleteTranscript;
use App\Modules\Transcripts\Models\Transcript;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Interview audio is a source's voice: it goes after 30 days; the text stays until the reporter deletes it. */
#[Description('Delete interview audio older than 30 days (the transcripts stay)')]
#[Signature('transcripts:prune')]
final class PruneTranscriptAudioCommand extends Command
{
    public const int DAYS = 30;

    public function handle(DeleteTranscript $delete): int
    {
        $count = 0;

        $old = Transcript::query()->whereNull('audio_deleted_at')->whereNotNull('audio_path')->whereNotIn('status', [Transcript::QUEUED, Transcript::RUNNING])
            ->where('created_at', '<', now()->subDays(self::DAYS))->get();

        foreach ($old as $transcript) {
            $delete->deleteAudio($transcript);
            $count++;
        }

        $this->info($count.' recordings deleted.');

        return self::SUCCESS;
    }
}
