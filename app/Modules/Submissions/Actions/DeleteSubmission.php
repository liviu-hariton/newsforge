<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Actions;

use App\Modules\Submissions\Models\Submission;
use Illuminate\Support\Facades\Storage;

/** Deletes a submission and its files; copies already in the media library stay there. */
final readonly class DeleteSubmission
{
    public function handle(Submission $submission): void
    {
        Storage::disk(Submit::DISK)->deleteDirectory('submissions/'.$submission->id);
        $submission->delete();
    }
}
