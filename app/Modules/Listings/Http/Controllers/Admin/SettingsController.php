<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers\Admin;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Settings\ListingSettings;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Listings → Settings: which types are shown and open to readers, prices, periods, photos. */
final class SettingsController
{
    public function edit(ListingSettings $settings): View
    {
        return view('listings.admin.settings', ['settings' => $settings, 'currency' => config()->string('newsforge.currency')]);
    }

    public function update(Request $request, ListingSettings $settings): RedirectResponse
    {
        $money = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100000'];
        $request->validate([
            'types' => ['nullable', 'array'],
            'types.*' => [Rule::in(Listing::TYPES)],
            'reader_types' => ['nullable', 'array'],
            'reader_types.*' => [Rule::in(Listing::TYPES)],
            'fees' => ['array'],
            'fees.*' => $money,
            'featured_fees' => ['array'],
            'featured_fees.*' => $money,
            'featured_days' => ['required', 'integer', 'min:1', 'max:90'],
            'durations' => ['array'],
            'durations.*' => ['required', 'integer', 'min:1', 'max:365'],
            'max_photos' => ['required', 'integer', 'min:1', 'max:20'],
            'remind_days' => ['required', 'integer', 'min:1', 'max:30'],
        ]);
        $currency = config()->string('newsforge.currency');
        $minor = (static fn (mixed $value): int => is_numeric($value) ? Money::of((string) $value, $currency, roundingMode: RoundingMode::HalfUp)->getMinorAmount()->toInt() : 0);
        $chosen = static fn (string $field): array => array_values(array_filter(Listing::TYPES, static fn (string $type): bool => in_array($type, (array) $request->input($field, []), true)));
        $types = $chosen('types');
        $fees = (array) $request->input('fees', []);
        $featured = (array) $request->input('featured_fees', []);
        $durations = (array) $request->input('durations', []);

        $settings->types = $types;
        $settings->reader_types = array_values(array_intersect($chosen('reader_types'), $types));
        $settings->fees = array_combine(Listing::TYPES, array_map(static fn (string $t): int => $minor($fees[$t] ?? 0), Listing::TYPES));
        $settings->featured_fees = array_combine(Listing::TYPES, array_map(static fn (string $t): int => $minor($featured[$t] ?? 0), Listing::TYPES));
        $settings->featured_days = $request->integer('featured_days');
        $settings->durations = ['classified' => is_numeric($durations['classified'] ?? null) ? (int) $durations['classified'] : 30, 'job' => is_numeric($durations['job'] ?? null) ? (int) $durations['job'] : 30];
        $settings->max_photos = $request->integer('max_photos');
        $settings->remind_days = $request->integer('remind_days');
        $settings->save();

        return back()->with('status', __('listings.admin.settings_saved'));
    }
}
