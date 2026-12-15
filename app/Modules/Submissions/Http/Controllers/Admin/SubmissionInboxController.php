<?php

declare(strict_types=1);

namespace App\Modules\Submissions\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Submissions\Actions\AddToLibrary;
use App\Modules\Submissions\Actions\DeleteSubmission;
use App\Modules\Submissions\Actions\Submit;
use App\Modules\Submissions\Models\Submission;
use App\Modules\Submissions\Models\SubmissionFile;
use App\Modules\Submissions\Settings\SubmissionSettings;
use App\Modules\Submissions\Support\SubmissionPages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Admin → Reader photos (submissions.manage): look, verify, take into the media library, or decline. */
final readonly class SubmissionInboxController
{
    public function index(Request $request, SubmissionSettings $settings, SubmissionPages $pages): View
    {
        $status = in_array($request->query('status'), [...Submission::STATUSES, 'all'], true) ? (string) $request->query('status') : 'new';
        $query = Submission::query()->with('files:id,submission_id,mime,media_id')->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        return view('submissions.admin.index', ['submissions' => $query->paginate(24)->withQueryString(), 'status' => $status, 'settings' => $settings, 'formUrl' => $pages->page('form', app()->getLocale() === 'en' ? 'en' : 'ro')]);
    }

    public function show(Submission $submission, ReaderAccounts $readers): View
    {
        return view('submissions.admin.show', ['submission' => $submission->load('files'), 'reader' => $readers->find($submission->reader_id)]);
    }

    public function file(Submission $submission, SubmissionFile $file): BinaryFileResponse
    {
        abort_unless($file->submission_id === $submission->id && Storage::disk(Submit::DISK)->exists($file->path), 404);

        return response()->file(Storage::disk(Submit::DISK)->path($file->path), ['Content-Type' => $file->mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; img-src 'self'; media-src 'self'"])->setPrivate();
    }

    public function library(Request $request, AddToLibrary $add, Submission $submission, SubmissionFile $file): RedirectResponse
    {
        abort_unless($file->submission_id === $submission->id && $file->isImage(), 404);
        abort_if($submission->status === 'rejected', 409);
        $id = $add->handle($file, $this->user($request));

        return $id === null
            ? back()->withErrors(['file' => __('submissions.admin.not_image')])
            : back()->with('status', __('submissions.admin.added'));
    }

    public function decide(Request $request, Submission $submission): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(Submission::STATUSES)], 'review_note' => ['nullable', 'string', 'max:1000']]);
        $user = $this->user($request);
        $submission->forceFill([
            'status' => $request->string('status')->value(),
            'review_note' => $request->filled('review_note') ? $request->string('review_note')->trim()->value() : null,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ])->save();
        activity('submissions')->causedBy($user)->performedOn($submission)->withProperties(['status' => $submission->status])->log('reader submission reviewed');

        return back()->with('status', __('submissions.admin.saved'));
    }

    public function destroy(Request $request, DeleteSubmission $delete, Submission $submission): RedirectResponse
    {
        activity('submissions')->causedBy($request->user())->withProperties(['id' => $submission->id])->log('reader submission deleted');
        $delete->handle($submission);

        return to_route('admin.submissions.index')->with('status', __('submissions.admin.deleted'));
    }

    public function settings(Request $request, SubmissionSettings $settings): RedirectResponse
    {
        $settings->enabled = $request->boolean('enabled');
        $settings->save();
        activity('submissions')->causedBy($request->user())->withProperties(['enabled' => $settings->enabled])->log('reader submission settings changed');

        return back()->with('status', __('submissions.admin.saved'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
