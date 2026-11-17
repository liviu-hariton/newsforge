<?php

declare(strict_types=1);

namespace App\Modules\Ads\Http\Controllers\Admin;

use App\Modules\Ads\Data\AdSlot;
use App\Modules\Ads\Models\AdCampaign;
use App\Modules\Taxonomy\Contracts\Terms;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ads → Campaigns: direct and house campaigns, their slots, sections, dates and counts. */
final readonly class CampaignController
{
    public function __construct(private Terms $terms) {}

    public function index(): View
    {
        return view('ads.admin.index', ['campaigns' => AdCampaign::query()->orderByDesc('is_active')->latest()->paginate(30)]);
    }

    public function create(): View
    {
        return $this->form(new AdCampaign(['kind' => 'direct', 'slots' => [AdSlot::Article->value], 'is_active' => true, 'weight' => 1]));
    }

    public function store(Request $request): RedirectResponse
    {
        $campaign = AdCampaign::query()->create($this->validated($request));

        return to_route('admin.ads.edit', $campaign)->with('status', __('ads.admin.saved'));
    }

    public function edit(AdCampaign $campaign): View
    {
        return $this->form($campaign);
    }

    public function update(Request $request, AdCampaign $campaign): RedirectResponse
    {
        $campaign->update($this->validated($request));

        return back()->with('status', __('ads.admin.saved'));
    }

    private function form(AdCampaign $campaign): View
    {
        return view('ads.admin.form', ['campaign' => $campaign, 'categories' => $this->terms->categoryTree(app()->getLocale()), 'slots' => AdSlot::cases()]);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'kind' => ['required', Rule::in(['direct', 'house'])],
            'advertiser' => ['required', 'string', 'max:160'],
            'paid_by' => ['nullable', 'string', 'max:160'],
            'headline' => ['required', 'string', 'max:120'],
            'text' => ['nullable', 'string', 'max:240'],
            'link_url' => ['required', 'url:https,http', 'max:500'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => [Rule::enum(AdSlot::class)],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
        ]);
        $tz = config()->string('app.timezone');
        $date = static fn (string $field): ?CarbonImmutable => $request->filled($field) ? CarbonImmutable::parse($request->string($field)->value(), $tz) : null;
        $categories = array_values(array_unique(array_map(intval(...), array_filter((array) $request->input('category_ids', []), is_numeric(...)))));

        return [
            'name' => $request->string('name')->trim()->value(),
            'kind' => $request->string('kind')->value(),
            'advertiser' => $request->string('advertiser')->trim()->value(),
            'paid_by' => $request->filled('paid_by') ? $request->string('paid_by')->trim()->value() : null,
            'headline' => $request->string('headline')->trim()->value(),
            'text' => $request->filled('text') ? $request->string('text')->trim()->value() : null,
            'link_url' => $request->string('link_url')->trim()->value(),
            'media_id' => $request->filled('media_id') ? $request->integer('media_id') : null,
            'slots' => array_values(array_unique(array_filter((array) $request->input('slots', []), is_string(...)))),
            'category_ids' => $categories === [] ? null : $categories,
            'starts_at' => $date('starts_at'),
            'ends_at' => $date('ends_at'),
            'is_active' => $request->boolean('is_active'),
            'weight' => $request->integer('weight', 1),
        ];
    }
}
