<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Controllers\Admin;

use App\Modules\Audience\Actions\SetReaderAccounts;
use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Settings\ReaderSettings;
use App\Modules\Membership\Contracts\Memberships;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Settings → Readers: whether readers can have accounts on the site. */
final readonly class SettingsController
{
    public function __construct(private ReaderSettings $settings, private Memberships $memberships) {}

    public function edit(): View
    {
        return view('audience.admin.settings', [
            'settings' => $this->settings,
            'readers' => Reader::query()->count(),
            'members' => $this->memberships->running(),
        ]);
    }

    public function update(Request $request, SetReaderAccounts $set): RedirectResponse
    {
        $request->validate(['accounts' => ['boolean']]);
        $on = $request->boolean('accounts');

        // Members pay for access they reach by signing in: accounts stay on until no membership runs.
        if (! $on && $this->settings->accounts && ($members = $this->memberships->running()) > 0) {
            return back()->withErrors(['accounts' => trans_choice('audience.settings.members_running', $members, ['count' => $members])]);
        }

        $set->handle($on);

        return to_route('admin.settings.readers.edit')->with('status', __('audience.settings.saved'));
    }
}
