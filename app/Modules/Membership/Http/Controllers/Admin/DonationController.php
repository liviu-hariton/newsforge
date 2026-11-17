<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Settings\DonationSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Members → Donations: who gave, how much, monthly gifts running; and the donation settings. */
final class DonationController
{
    public function index(DonationSettings $settings): View
    {
        return view('membership.admin.donations', [
            'donations' => Donation::query()->where('status', '!=', 'pending')->latest('id')->paginate(30),
            'monthly' => Donation::query()->toBase()->where('status', 'active')->selectRaw('currency, count(*) as donors, sum(amount) as amount')->groupBy('currency')->get(),
            'settings' => $settings,
        ]);
    }

    public function settings(Request $request, DonationSettings $settings): RedirectResponse
    {
        $request->validate([
            'amounts' => ['required', 'string', 'max:60', 'regex:/^\s*\d{1,6}(\s*,\s*\d{1,6}){0,5}\s*$/'],
            'minimum' => ['required', 'integer', 'between:1,1000'],
        ]);
        $settings->enabled = $request->boolean('enabled');
        $settings->amounts = (string) preg_replace('/\s+/', '', $request->string('amounts')->value());
        $settings->minimum = $request->integer('minimum');
        $settings->monthly = $request->boolean('monthly');
        $settings->supporters_page = $request->boolean('supporters_page');
        $settings->save();

        return back()->with('status', __('membership.admin.settings_saved'));
    }
}
