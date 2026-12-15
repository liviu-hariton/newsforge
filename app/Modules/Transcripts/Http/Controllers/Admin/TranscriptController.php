<?php

declare(strict_types=1);

namespace App\Modules\Transcripts\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Transcripts\Actions\DeleteTranscript;
use App\Modules\Transcripts\Actions\StartTranscript;
use App\Modules\Transcripts\Jobs\TranscribeInterview;
use App\Modules\Transcripts\Models\Transcript;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Interview transcripts. Each one is its reporter's: nobody else sees it, except people who manage transcripts
 * (for when a reporter leaves). The audio is served only to them, never cached.
 */
final class TranscriptController
{
    public function index(Request $request, Drivers $drivers): View
    {
        $user = $this->user($request);
        $search = trim($request->string('q')->value());
        $query = $this->visible($user)->with('user:id,name')->latest('id');

        if ($search !== '') {
            $like = '%'.addcslashes(mb_substr($search, 0, 100), '%_\\').'%';
            $query->where(static function (Builder $where) use ($like): void {
                $where->where('title', 'ilike', $like)->orWhere('text', 'ilike', $like);
            });
        }

        return view('transcripts.admin.index', [
            'transcripts' => $query->paginate(25)->withQueryString(),
            'search' => $search,
            'ready' => $drivers->default(DriverFamily::Transcription) instanceof DriverDefinition,
            'canSetUp' => $user->can(Permission::SettingsManage->value),
            'working' => $this->visible($user)->whereIn('status', [Transcript::QUEUED, Transcript::RUNNING])->exists(),
        ]);
    }

    public function store(Request $request, StartTranscript $start, Drivers $drivers): RedirectResponse
    {
        abort_if(! $drivers->default(DriverFamily::Transcription) instanceof DriverDefinition, 409);
        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'audio' => ['required', 'file', 'max:'.Transcript::MAX_KB, 'mimetypes:'.implode(',', array_keys(Transcript::AUDIO))],
            'language' => ['nullable', Rule::in(array_keys(self::languages()))],
            'speakers' => ['boolean'],
        ]);
        $audio = $request->file('audio');
        abort_unless($audio instanceof UploadedFile, 422);
        $transcript = $start->handle($this->user($request), $audio, $request->string('title')->trim()->value(), $request->filled('language') ? $request->string('language')->value() : null, $request->boolean('speakers'));

        return to_route('admin.transcripts.show', $transcript)->with('status', __('transcripts.started'));
    }

    public function show(Request $request, Transcript $transcript): View
    {
        $this->authorise($request, $transcript);

        return view('transcripts.admin.show', ['transcript' => $transcript, 'languages' => self::languages()]);
    }

    public function audio(Request $request, Transcript $transcript): BinaryFileResponse
    {
        $this->authorise($request, $transcript);
        abort_unless($transcript->hasAudio() && Storage::disk(Transcript::DISK)->exists((string) $transcript->audio_path), 404);

        // Symfony makes a file response public unless told otherwise: a source's voice is never cached on the way.
        return response()->file(Storage::disk(Transcript::DISK)->path((string) $transcript->audio_path), [
            'Content-Type' => (string) $transcript->audio_mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ])->setPrivate();
    }

    /** The reporter's corrections: the title, the text and the speakers' names. */
    public function update(Request $request, Transcript $transcript): RedirectResponse
    {
        $this->authorise($request, $transcript);
        $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'text' => ['nullable', 'string', 'max:500000'],
            'speaker_names' => ['array', 'max:20'],
            'speaker_names.*' => ['nullable', 'string', 'max:80'],
        ]);
        $names = [];

        foreach ((array) $request->input('speaker_names', []) as $label => $name) {
            if (is_string($label) && is_string($name) && trim($name) !== '') {
                $names[$label] = trim($name);
            }
        }

        $transcript->forceFill([
            'title' => $request->string('title')->trim()->value(),
            'text' => $request->has('text') ? $request->string('text')->value() : $transcript->text,
            'speaker_names' => $names,
        ])->save();

        return to_route('admin.transcripts.show', $transcript)->with('status', __('transcripts.saved'));
    }

    public function retry(Request $request, Transcript $transcript): RedirectResponse
    {
        $this->authorise($request, $transcript);
        abort_unless($transcript->status === Transcript::FAILED && $transcript->hasAudio(), 409);
        $transcript->forceFill(['status' => Transcript::QUEUED, 'reason' => null])->save();
        dispatch(new TranscribeInterview($transcript->id));

        return to_route('admin.transcripts.show', $transcript)->with('status', __('transcripts.started'));
    }

    public function destroy(Request $request, DeleteTranscript $delete, Transcript $transcript): RedirectResponse
    {
        $this->authorise($request, $transcript);
        abort_if($transcript->isWorking(), 409);
        $delete->handle($transcript);

        return to_route('admin.transcripts.index')->with('status', __('transcripts.deleted'));
    }

    /** @return array<string, string> code => name, for the language field */
    public static function languages(): array
    {
        $names = __('transcripts.languages');
        $languages = [];

        foreach (is_array($names) ? $names : [] as $code => $name) {
            if (is_string($code) && is_string($name)) {
                $languages[$code] = $name;
            }
        }

        return $languages;
    }

    /** @return Builder<Transcript> */
    private function visible(User $user): Builder
    {
        $query = Transcript::query();

        return $user->can(Permission::TranscriptsManage->value) ? $query : $query->where('user_id', $user->id);
    }

    private function authorise(Request $request, Transcript $transcript): void
    {
        $user = $this->user($request);
        abort_unless($transcript->user_id === $user->id || $user->can(Permission::TranscriptsManage->value), 404);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
