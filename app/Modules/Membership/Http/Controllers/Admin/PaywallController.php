<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderGroups;
use App\Modules\Membership\Settings\PaywallSettings;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Members → Paywall: the meter, the registration wall, free sections and groups that read everything. */
final class PaywallController
{
    public function edit(PaywallSettings $settings, Terms $terms, ReaderGroups $groups, ReaderAccounts $accounts): View
    {
        return view('membership.admin.paywall', ['settings' => $settings, 'categories' => $terms->categoryTree(), 'groups' => $groups->all(), 'accounts' => $accounts->enabled()]);
    }

    public function update(Request $request, PaywallSettings $settings): RedirectResponse
    {
        $request->validate([
            'meter_limit' => ['required', 'integer', 'between:0,100'],
            'gift_links_per_month' => ['required', 'integer', 'between:0,100'],
            'registration_after' => ['required', 'integer', 'between:0,100'],
            'teaser_blocks' => ['required', 'integer', 'between:1,10'],
            'free_category_ids' => ['array'],
            'free_category_ids.*' => ['integer'],
            'access_group_ids' => ['array'],
            'access_group_ids.*' => ['integer'],
        ]);
        $ids = static fn (string $key): array => array_values(array_unique(array_map(static fn (mixed $v): int => is_numeric($v) ? (int) $v : 0, (array) $request->input($key, []))));

        $settings->meter_limit = $request->integer('meter_limit');
        $settings->gift_links_per_month = $request->integer('gift_links_per_month');
        $settings->registration_after = $request->integer('registration_after');
        $settings->teaser_blocks = $request->integer('teaser_blocks');
        $settings->free_category_ids = $ids('free_category_ids');
        $settings->access_group_ids = $ids('access_group_ids');
        $settings->save();

        $user = $request->user();
        activity('membership')->causedBy($user instanceof User ? $user : null)->withProperties(['meter_limit' => $settings->meter_limit, 'registration_after' => $settings->registration_after, 'gift_links_per_month' => $settings->gift_links_per_month])->log('changed the paywall');

        return back()->with('status', __('membership.admin.settings_saved'));
    }
}
