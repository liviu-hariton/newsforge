<?php

declare(strict_types=1);

namespace App\Modules\Import\Console;

use App\Modules\Import\Actions\StartImport;
use App\Modules\Import\Models\ImportRun;
use App\Modules\Import\Support\WordpressImporter;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

/**
 * The WordPress importer from the console, for exports too big to upload:
 * runs here, step by step, instead of on the queue.
 */
#[Description('Import a WordPress site: stories, pages, authors, categories, tags, images, comments and redirects')]
#[Signature('newsforge:import-wordpress
        {source : A WordPress export file (WXR) or the site\'s address}
        {--locale= : The edition to import into (the default edition when left out)}
        {--no-comments : Leave the comments behind}
        {--no-media : Leave the images behind}
        {--no-redirects : Do not redirect the old addresses}
        {--no-pages : Leave the pages behind}
        {--drafts : Bring drafts too}')]
final class ImportWordpressCommand extends Command
{
    public function handle(StartImport $start, WordpressImporter $importer, Editions $editions): int
    {
        $source = (string) $this->argument('source');
        $locale = is_string($this->option('locale')) ? $this->option('locale') : $editions->default();

        if (! in_array($locale, $editions->enabled(), true)) {
            $this->error(__('import.console.locale', ['locale' => $locale]));

            return self::FAILURE;
        }

        $file = is_file($source) ? new UploadedFile($source, basename($source), 'text/xml', null, true) : null;

        if (! $file instanceof UploadedFile && ! preg_match('~^(https?://)?[\w.-]+\.[a-z]{2,}~i', $source)) {
            $this->error(__('import.console.source'));

            return self::FAILURE;
        }

        $run = $start->handle($file, $file instanceof UploadedFile ? null : $source, $locale, [
            'comments' => ! $this->option('no-comments'),
            'media' => ! $this->option('no-media'),
            'redirects' => ! $this->option('no-redirects'),
            'pages' => ! $this->option('no-pages'),
            'drafts' => (bool) $this->option('drafts'),
        ], null, queue: false);

        $bar = null;

        while ($importer->step($run)) {
            if ($run->stage === 'content' && $run->total > 0) {
                $bar ??= $this->output->createProgressBar($run->total);
                $bar->setProgress($run->processed);
            }
        }

        $bar?->finish();
        $this->newLine();
        $run->refresh();

        if ($run->status !== 'done') {
            $this->error(__('import.errors.'.($run->error ?? 'unexpected')));

            return self::FAILURE;
        }

        $this->table([__('import.admin.what'), __('import.admin.how_many')], array_map(static fn (string $key): array => [__('import.counts.'.$key), $run->counts[$key] ?? 0], ImportRun::COUNTS));

        foreach (array_slice($run->warnings, -20) as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }
}
