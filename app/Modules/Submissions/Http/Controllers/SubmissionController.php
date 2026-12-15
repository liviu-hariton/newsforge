<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Submissions\Actions\Submit;
use App\Modules\Submissions\Models\Submission;
use App\Modules\Submissions\Models\SubmissionFile;
use App\Modules\Submissions\Settings\SubmissionSettings;
use App\Modules\Submissions\Support\SubmissionPages;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

/**
 * Readers send photos and videos (PLAN › UGC submissions): signed in, with
 * the rights they grant spelled out and agreed to. "My photos" shows what
 * they sent and what the newsroom decided.
 */
final readonly class SubmissionController
{
    public const int MAX_FILES = 5;

    /** All files of one sending, under the web server's 64 MB request limit. */
    public const int MAX_TOTAL_KB = 61_440;

    public function __construct(private ReaderAccounts $readers, private ReaderPages $pages, private Editions $editions, private SubmissionPages $submissionPages, private SubmissionSettings $settings) {}

    public function form(Request $request, Newsroom $newsroom): Response|RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->reader($request);

        if (! $reader instanceof ReaderView) {
            return redirect()->to($this->pages->url('login', $locale));
        }

        return response()->view('submissions.form', [
            'locale' => $locale,
            'reader' => $reader,
            'newsroom' => $newsroom->identity($locale)->name,
            'action' => $this->submissionPages->page('form', $locale),
            'account' => $this->submissionPages->page('account', $locale),
            'sent' => session('submission_sent') === true,
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Submit $submit): RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->reader($request);

        if (! $reader instanceof ReaderView) {
            return redirect()->to($this->pages->url('login', $locale));
        }

        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:20', 'max:4000'],
            'place' => ['nullable', 'string', 'max:200'],
            'taken_on' => ['nullable', 'date', 'before_or_equal:today'],
            'credit' => ['required', 'in:name,reader'],
            'credit_name' => ['nullable', 'required_if:credit,name', 'string', 'max:120'],
            'people' => ['required', 'in:none,agreed,not_asked'],
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => ['file', 'mimetypes:'.implode(',', [...SubmissionFile::IMAGES, ...SubmissionFile::VIDEOS]), 'max:'.self::MAX_TOTAL_KB],
            'own' => ['accepted'],
            'licence' => ['accepted'],
        ]);

        $files = array_values(array_filter((array) $request->file('files'), static fn (mixed $f): bool => $f instanceof UploadedFile));
        validator([], [])->after(static function (Validator $validator) use ($files): void {
            if (array_sum(array_map(static fn (UploadedFile $f): int => (int) $f->getSize(), $files)) > self::MAX_TOTAL_KB * 1024) {
                $validator->errors()->add('files', __('submissions.public.too_big', ['mb' => intdiv(self::MAX_TOTAL_KB, 1024)]));
            }
        })->validate();

        $people = $request->string('people')->value();
        $submit->handle($reader->id, $locale, [
            'title' => $request->string('title')->trim()->value(),
            'description' => $request->string('description')->trim()->value(),
            'place' => $request->filled('place') ? $request->string('place')->trim()->value() : null,
            'taken_on' => $request->filled('taken_on') ? $request->string('taken_on')->value() : null,
            'credit_name' => $request->string('credit')->value() === 'name' ? $request->string('credit_name')->trim()->value() : null,
            'people_consent' => $people === 'none' ? null : $people === 'agreed',
        ], $files);

        return redirect()->to($this->submissionPages->page('form', $locale))->with('submission_sent', true);
    }

    public function account(Request $request): Response|RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->reader($request);

        if (! $reader instanceof ReaderView) {
            return redirect()->to($this->pages->url('login', $locale));
        }

        return response()->view('submissions.account', [
            'locale' => $locale,
            'pages' => $this->pages,
            'reader' => $reader,
            'section' => 'photos',
            'title' => __('submissions.account.title'),
            'submissions' => Submission::query()->where('reader_id', $reader->id)->withCount('files')->latest()->limit(100)->get(),
            'form' => $this->submissionPages->page('form', $locale),
        ])->header('Cache-Control', 'no-store');
    }

    private function locale(Request $request): string
    {
        abort_unless($this->settings->enabled && $this->readers->enabled(), 404);

        $edition = $request->route('edition');
        $locale = is_string($edition) && $this->editions->isEnabled($edition) ? $edition : $this->editions->default();
        app()->setLocale($locale);

        return $locale;
    }

    private function reader(Request $request): ?ReaderView
    {
        $reader = $this->readers->current();

        if (! $reader instanceof ReaderView) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return $reader;
    }
}
