<?php

declare(strict_types=1);

namespace App\Modules\Tips\Actions;

use App\Modules\Tips\Models\Tip;
use App\Modules\Tips\Models\TipFile;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores a tip: encrypted text, encrypted files on the private disk under
 * random names. Nothing about the sender's connection is kept.
 */
final readonly class ReceiveTip
{
    public function __construct(private Factory $storage) {}

    /** @param list<UploadedFile> $files */
    public function handle(string $message, ?string $name, ?string $contact, string $locale, array $files): Tip
    {
        $disk = $this->storage->disk(config()->string('newsforge.storage.private_disk', 'local'));
        $written = [];

        try {
            return DB::transaction(static function () use ($message, $name, $contact, $locale, $files, $disk, &$written): Tip {
                $tip = Tip::query()->create(['message' => trim($message), 'name' => $name, 'contact' => $contact, 'locale' => $locale, 'status' => 'new']);

                foreach ($files as $file) {
                    $path = 'tips/'.Str::random(40).'.bin';
                    $disk->put($path, Crypt::encryptString(base64_encode((string) file_get_contents((string) $file->getRealPath()))));
                    $written[] = $path;
                    TipFile::query()->create(['tip_id' => $tip->id, 'path' => $path, 'name' => mb_substr($file->getClientOriginalName(), 0, 200), 'mime' => mb_substr((string) $file->getMimeType(), 0, 120), 'size' => (int) $file->getSize(), 'created_at' => now()]);
                }

                return $tip;
            });
        } catch (Throwable $throwable) {
            foreach ($written as $path) {
                $disk->delete($path);
            }

            throw $throwable;
        }
    }
}
