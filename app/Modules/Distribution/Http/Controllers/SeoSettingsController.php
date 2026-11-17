<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Http\Controllers;

use App\Modules\Distribution\Settings\DistributionSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Settings → SEO and AI: crawler policy, TDM reservation, IndexNow, Preferred Sources. */
final class SeoSettingsController
{
    public function edit(DistributionSettings $settings): View
    {
        return view('distribution.settings', ['settings' => $settings, 'bots' => (array) config('newsforge.seo.bots', [])]);
    }

    public function update(Request $request, DistributionSettings $settings): RedirectResponse
    {
        $request->validate([
            'search_bots' => ['boolean'],
            'training_bots' => ['boolean'],
            'tdm_policy_url' => ['nullable', 'url:https', 'max:500'],
            'indexnow' => ['boolean'],
            'preferred_sources' => ['boolean'],
        ]);

        $settings->search_bots = $request->boolean('search_bots');
        $settings->training_bots = $request->boolean('training_bots');
        $settings->tdm_policy_url = $request->filled('tdm_policy_url') ? $request->string('tdm_policy_url')->value() : null;
        $settings->indexnow = $request->boolean('indexnow');
        $settings->indexnow_key ??= bin2hex(random_bytes(16));
        $settings->preferred_sources = $request->boolean('preferred_sources');
        $settings->save();

        Cache::forget('sitemap:index');

        return to_route('admin.settings.seo.edit')->with('status', __('distribution.settings.saved'));
    }
}
