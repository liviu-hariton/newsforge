<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Actions;

use App\Models\User;
use App\Modules\Media\Contracts\MediaImport;
use App\Modules\Submissions\Models\SubmissionFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Copies a reader's photo into the media library, credited as the reader
 * asked, so it can be used in stories. The submission counts as accepted.
 */
final readonly class AddToLibrary
{
    public function __construct(private MediaImport $media) {}

    public function handle(SubmissionFile $file, User $user): ?int
    {
        if ($file->media_id !== null) {
            return $file->media_id;
        }

        $submission = $file->submission;
        // The library takes the file it is given; it gets a copy, and the reader's original stays private.
        $copy = sys_get_temp_dir().'/nf-ugc-'.bin2hex(random_bytes(12));
        copy(Storage::disk(Submit::DISK)->path($file->path), $copy);

        try {
            $id = $this->media->image(
                $copy,
                $file->original_name,
                $submission->locale,
                title: $submission->title,
                caption: $submission->place !== null ? $submission->title.' ('.$submission->place.')' : $submission->title,
                credit: $submission->credit($submission->locale),
                uploadedBy: $user->id,
            );
        } finally {
            if (is_file($copy)) {
                File::delete($copy);
            }
        }

        if ($id === null) {
            return null;
        }

        $file->forceFill(['media_id' => $id])->save();

        if ($submission->status === 'new') {
            $submission->forceFill(['status' => 'accepted', 'reviewed_by' => $user->id, 'reviewed_at' => now()])->save();
        }

        activity('submissions')->causedBy($user)->performedOn($submission)->withProperties(['file' => $file->id, 'media_id' => $id])->log('reader photo added to the media library');

        return $id;
    }
}
