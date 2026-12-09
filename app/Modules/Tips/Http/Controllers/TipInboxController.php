<?php

declare(strict_types=1);

namespace App\Modules\Tips\Http\Controllers;

use App\Models\User;
use App\Modules\Tips\Actions\DeleteTip;
use App\Modules\Tips\Models\Tip;
use App\Modules\Tips\Models\TipFile;
use App\Modules\Tips\Settings\TipSettings;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** The tips inbox (tips.read): every opening and download is recorded in the activity log. */
final class TipInboxController
{
    public function index(Request $request, TipSettings $settings): View
    {
        $status = $request->string('status')->value();

        return view('tips.inbox', [
            'tips' => Tip::query()->withCount('files')->when(in_array($status, Tip::STATUSES, true), static fn (Builder $q): Builder => $q->where('status', $status))->latest()->paginate(30)->withQueryString(),
            'status' => $status,
            'retention' => $settings->retention_days,
        ]);
    }

    public function show(Request $request, Tip $tip): View
    {
        activity('tips')->causedBy($this->user($request))->performedOn($tip)->log('opened');

        if ($tip->status === 'new') {
            $tip->update(['status' => 'reviewing']);
        }

        return view('tips.show', ['tip' => $tip->load('files'), 'statuses' => Tip::STATUSES]);
    }

    public function file(Request $request, Factory $storage, Tip $tip, TipFile $file): Response
    {
        abort_unless($file->tip_id === $tip->id, 404);
        activity('tips')->causedBy($this->user($request))->performedOn($tip)->log('downloaded a file');
        $disk = $storage->disk(config()->string('newsforge.storage.private_disk', 'local'));
        $contents = base64_decode(Crypt::decryptString((string) $disk->get($file->path)), true);
        abort_if($contents === false, 410);

        return response($contents, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="'.addcslashes(str_replace(["\r", "\n"], '', $file->name), '"\\').'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function update(Request $request, Tip $tip): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(Tip::STATUSES)]]);
        $tip->update(['status' => $request->string('status')->value()]);

        return to_route('admin.tips.show', $tip)->with('status', __('tips.inbox.saved'));
    }

    public function destroy(Request $request, DeleteTip $delete, Tip $tip): RedirectResponse
    {
        activity('tips')->causedBy($this->user($request))->log('deleted a tip');
        $delete->handle($tip);

        return to_route('admin.tips.index')->with('status', __('tips.inbox.deleted'));
    }

    public function settings(TipSettings $settings): View
    {
        return view('tips.settings', ['settings' => $settings]);
    }

    public function saveSettings(Request $request, TipSettings $settings): RedirectResponse
    {
        $request->validate(['enabled' => ['boolean'], 'signal' => ['nullable', 'string', 'max:100'], 'securedrop' => ['nullable', 'string', 'max:300'], 'retention_days' => ['required', 'integer', 'between:7,730']]);
        $settings->enabled = $request->boolean('enabled');
        $settings->signal = $request->filled('signal') ? $request->string('signal')->value() : null;
        $settings->securedrop = $request->filled('securedrop') ? $request->string('securedrop')->value() : null;
        $settings->retention_days = $request->integer('retention_days');
        $settings->save();
        activity('tips')->causedBy($this->user($request))->withProperties(['enabled' => $settings->enabled, 'signal' => $settings->signal, 'securedrop' => $settings->securedrop, 'retention_days' => $settings->retention_days])->log('changed the tip page settings');

        return to_route('admin.tips.settings')->with('status', __('tips.inbox.saved'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
