<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Actions;

use App\Modules\Submissions\Models\Submission;
use App\Modules\Submissions\Models\SubmissionFile;
use App\Modules\Submissions\Support\FileFacts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Keeps a reader's photos or videos on the private disk, with what they
 * said about them and the rights they granted. Nothing is public until the
 * newsroom adds a photo to its media library.
 */
final readonly class Submit
{
    public const string DISK = 'local';

    /**
     * @param  array{title: string, description: string, place: string|null, taken_on: string|null, credit_name: string|null, people_consent: bool|null}  $data
     * @param  list<UploadedFile>  $files
     */
    public function handle(int $readerId, string $locale, array $data, array $files): Submission
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($readerId, $locale, $data, $files, &$stored): Submission {
                $submission = Submission::query()->create($data + [
                    'reader_id' => $readerId,
                    'locale' => $locale,
                    'licence' => Submission::LICENCE,
                    'rights_confirmed_at' => now(),
                ]);

                foreach ($files as $file) {
                    $mime = (string) $file->getMimeType();
                    $path = (string) $file->storeAs('submissions/'.$submission->id, Str::random(40).'.'.($file->guessExtension() ?? 'bin'), self::DISK);
                    $stored[] = $path;
                    SubmissionFile::query()->create([
                        'submission_id' => $submission->id,
                        'path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 200),
                        'mime' => $mime,
                        'bytes' => (int) $file->getSize(),
                        'meta' => FileFacts::read((string) $file->getRealPath(), $mime) ?: null,
                    ]);
                }

                return $submission;
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($stored);

            throw $e;
        }
    }
}
