<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Http\Controllers;

use App\Modules\Fronts\Data\BannerKind;
use App\Modules\Fronts\Models\BreakingBanner;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Push\Contracts\BrowserAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The breaking-news banner: one at a time per edition, always with an end time. */
final class BannerController
{
    public function index(Editions $editions, BrowserAlerts $alerts): View
    {
        return view('fronts.admin.banners', [
            'push' => $alerts->available(),
            'pushAudience' => $alerts->available() ? $alerts->breakingAudience($editions->default()) : 0,
            'banners' => BreakingBanner::query()->latest('starts_at')->limit(30)->get(),
            'kinds' => BannerKind::cases(),
            'editions' => $editions->enabled(),
        ]);
    }

    public function store(Request $request, Editions $editions, BrowserAlerts $alerts): RedirectResponse
    {
        $request->validate([
            'locale' => ['required', Rule::in($editions->enabled())],
            'kind' => ['required', Rule::enum(BannerKind::class)],
            'text' => ['required', 'string', 'max:200'],
            'url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://|/)~'],
            'hours' => ['required', 'integer', 'min:1', 'max:72'],
            'push' => ['boolean'],
        ]);

        $now = CarbonImmutable::now();
        $locale = $request->string('locale')->value();

        // One banner at a time: a new one ends the one showing.
        BreakingBanner::query()->where('locale', $locale)->where('ends_at', '>', $now)->update(['ends_at' => $now]);
        BreakingBanner::query()->create([
            'locale' => $locale,
            'kind' => $request->string('kind')->value(),
            'text' => $request->string('text')->trim()->value(),
            'url' => $request->filled('url') ? $request->string('url')->value() : null,
            'starts_at' => $now,
            'ends_at' => $now->addHours($request->integer('hours')),
            'created_by' => $request->user()?->getAuthIdentifier(),
        ]);

        // A breaking-news alert only on request: the banner alone reaches readers already on the site.
        if ($request->boolean('push') && $alerts->available()) {
            $alerts->breaking($locale, $request->string('text')->trim()->value(), $request->filled('url') ? $request->string('url')->value() : null);

            return to_route('admin.fronts.banners.index')->with('status', __('fronts.banners.shown').' '.__('push.banner.sent'));
        }

        return to_route('admin.fronts.banners.index')->with('status', __('fronts.banners.shown'));
    }

    public function end(BreakingBanner $banner): RedirectResponse
    {
        $banner->update(['ends_at' => CarbonImmutable::now()]);

        return to_route('admin.fronts.banners.index')->with('status', __('fronts.banners.ended'));
    }
}
