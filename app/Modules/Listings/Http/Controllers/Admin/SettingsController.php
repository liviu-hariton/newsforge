<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers\Admin;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Settings\ListingSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Listings → Settings: which types are shown and open to readers, prices, periods, photos. */
final class SettingsController
{
    public function edit(ListingSettings $settings): View
    {
        return view('listings.admin.settings', ['settings' => $settings]);
    }

    public function update(Request $request, ListingSettings $settings): RedirectResponse
    {
        $request->validate([
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::in(Listing::TYPES)],
            'posting' => ['required', 'array'],
            'posting.*' => [Rule::in(ListingSettings::POSTING)],
            'durations' => ['array'],
            'durations.*' => ['required', 'integer', 'min:1', 'max:365'],
            'max_photos' => ['required', 'integer', 'min:1', 'max:20'],
            'remind_days' => ['required', 'integer', 'min:1', 'max:30'],
            'trusted_after' => ['required', 'integer', 'min:0', 'max:100'],
        ], [], ['trusted_after' => mb_strtolower((string) __('listings.settings.trusted_after'))]);
        $posting = [];
        $durations = (array) $request->input('durations', []);

        foreach (Listing::TYPES as $type) {
            $who = $request->input('posting.'.$type);
            $posting[$type] = is_string($who) ? $who : ListingSettings::NOBODY;
        }

        $settings->types = array_values(array_filter(Listing::TYPES, static fn (string $type): bool => in_array($type, (array) $request->input('types', []), true)));
        $settings->posting = $posting;
        $settings->durations = ['classified' => is_numeric($durations['classified'] ?? null) ? (int) $durations['classified'] : 30, 'job' => is_numeric($durations['job'] ?? null) ? (int) $durations['job'] : 30];
        $settings->max_photos = $request->integer('max_photos');
        $settings->remind_days = $request->integer('remind_days');
        $settings->trusted_after = $request->integer('trusted_after');
        $settings->save();

        return back()->with('status', __('listings.admin.settings_saved'));
    }
}
