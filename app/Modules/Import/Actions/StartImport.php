<?php

declare(strict_types=1);

namespace App\Modules\Import\Actions;

use App\Modules\Import\Jobs\RunImport;
use App\Modules\Import\Models\ImportRun;
use App\Modules\Import\Wordpress\RestReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Starts a WordPress import: from an export file (kept on the local disk
 * until the import ends) or from a site's address (its REST API).
 */
final readonly class StartImport
{
    /** @param array<string, bool> $options comments, media, redirects, drafts, pages */
    public function handle(?UploadedFile $file, ?string $site, string $locale, array $options, ?int $userId, bool $queue = true): ImportRun
    {
        $path = $file?->storeAs('imports', Str::uuid().'.xml', 'local');

        $run = ImportRun::query()->create([
            'source' => $file instanceof UploadedFile ? 'wxr' : 'rest',
            'site' => $file instanceof UploadedFile ? null : RestReader::site((string) $site),
            'file' => is_string($path) ? $path : null,
            'locale' => $locale,
            'options' => array_map(boolval(...), array_intersect_key($options + ['comments' => true, 'media' => true, 'redirects' => true, 'drafts' => false, 'pages' => true], array_flip(['comments', 'media', 'redirects', 'drafts', 'pages']))),
            'status' => 'queued',
            'stage' => 'read',
            'total' => 0,
            'processed' => 0,
            'counts' => array_fill_keys(ImportRun::COUNTS, 0),
            'warnings' => [],
            'user_id' => $userId,
        ]);

        if ($queue) {
            dispatch(new RunImport($run->id));
        }

        return $run;
    }
}
