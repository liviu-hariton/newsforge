<?php

declare(strict_types=1);

namespace App\Modules\Import\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Import\Actions\StartImport;
use App\Modules\Import\Models\ImportRun;
use App\Modules\Import\Support\WordpressImporter;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Settings → Import: start a WordPress import and follow it. */
final readonly class ImportController
{
    public function __construct(private Editions $editions) {}

    public function index(): View
    {
        return view('import.admin.index', [
            'active' => ImportRun::query()->whereIn('status', ['queued', 'running'])->latest('id')->first(),
            'runs' => ImportRun::query()->latest('id')->limit(30)->get(),
            'editions' => $this->editions->enabled(),
            'default' => $this->editions->default(),
            'maxUpload' => $this->maxUploadMegabytes(),
        ]);
    }

    public function store(Request $request, StartImport $start): RedirectResponse
    {
        if (ImportRun::query()->whereIn('status', ['queued', 'running'])->exists()) {
            return back()->withErrors(['source' => __('import.admin.one_at_a_time')]);
        }

        $request->validate([
            'source' => ['required', Rule::in(['wxr', 'rest'])],
            'file' => ['exclude_unless:source,wxr', 'required', 'file', 'extensions:xml', 'mimetypes:text/xml,application/xml,text/plain,application/rss+xml', 'max:'.($this->maxUploadMegabytes() * 1024)],
            'site' => ['exclude_unless:source,rest', 'required', 'string', 'max:300', 'regex:~^(https?://)?[\w.-]+\.[a-z]{2,}(:\d+)?(/\S*)?$~i'],
            'locale' => ['required', Rule::in($this->editions->enabled())],
        ], [], [
            'file' => mb_strtolower((string) __('import.admin.file')),
            'site' => mb_strtolower((string) __('import.admin.site')),
        ]);

        $file = $request->file('file');
        $source = $request->string('source')->value();
        $user = $request->user();
        $run = $start->handle(
            $source === 'wxr' && $file instanceof UploadedFile ? $file : null,
            $source === 'rest' ? $request->string('site')->value() : null,
            $request->string('locale')->value(),
            [
                'media' => $request->boolean('media'),
                'comments' => $request->boolean('comments'),
                'redirects' => $request->boolean('redirects'),
                'pages' => $request->boolean('pages'),
                'drafts' => $source === 'wxr' && $request->boolean('drafts'),
            ],
            $user instanceof User ? $user->id : null,
        );

        return to_route('admin.import.show', $run)->with('status', __('import.admin.started'));
    }

    public function show(ImportRun $run): View
    {
        return view('import.admin.show', ['run' => $run, 'starter' => $run->user_id !== null ? User::query()->whereKey($run->user_id)->value('name') : null]);
    }

    public function cancel(ImportRun $run, WordpressImporter $importer): RedirectResponse
    {
        $importer->cancel($run);

        return to_route('admin.import.show', $run)->with('status', __('import.admin.cancelled'));
    }

    /** What PHP accepts in one upload, at most 512 MB: bigger exports go through the console command. */
    private function maxUploadMegabytes(): int
    {
        $bytes = static function (string $value): int {
            $value = trim($value);
            $number = (int) $value;

            return match (strtolower(substr($value, -1))) {
                'g' => $number * 1024 ** 3,
                'm' => $number * 1024 ** 2,
                'k' => $number * 1024,
                default => $number,
            };
        };
        $limits = array_filter([$bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))], static fn (int $limit): bool => $limit > 0);

        return max(1, intdiv(min([512 * 1024 ** 2, ...$limits]), 1024 ** 2));
    }
}
