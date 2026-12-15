<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Http\Controllers\Admin;

use App\Modules\Fediverse\Actions\SwitchFediverse;
use App\Modules\Fediverse\Models\FediverseFollower;
use App\Modules\Fediverse\Models\FediversePost;
use App\Modules\Fediverse\Support\Accounts;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Settings → Fediverse: the switch, and each edition's account with its followers. */
final readonly class SettingsController
{
    public function __construct(private Accounts $accounts, private Editions $editions) {}

    public function edit(): View
    {
        $rows = [];

        foreach ($this->editions->enabled() as $locale) {
            $rows[] = [
                'locale' => $locale,
                'handle' => $this->accounts->handle($locale),
                'followers' => FediverseFollower::query()->where('locale', $locale)->count(),
                'posts' => FediversePost::query()->where('locale', $locale)->whereNull('withdrawn_at')->count(),
            ];
        }

        return view('fediverse.admin.settings', ['enabled' => $this->accounts->enabled(), 'accounts' => $rows]);
    }

    public function update(Request $request, SwitchFediverse $switch): RedirectResponse
    {
        $request->validate(['enabled' => ['boolean']]);
        $switch->handle($request->boolean('enabled'));

        return to_route('admin.settings.fediverse.edit')->with('status', __('fediverse.settings.saved'));
    }
}
