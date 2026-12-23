<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers\Admin;

use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPlan;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Platform\Contracts\Editions;
use Brick\Math\RoundingMode;
use Brick\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Listings → Plans: what authors choose from when they post, per type. A
 * change applies to new listings only: the ones already sent keep the price
 * and the terms they were sent with.
 */
final class PlanController
{
    public function index(Payments $payments, ListingSettings $settings): View
    {
        $plans = ListingPlan::query()->orderBy('position')->orderBy('id')->get();

        return view('listings.admin.plans.index', [
            'plans' => $plans->groupBy('type'),
            'counts' => Listing::query()->toBase()->whereNotNull('plan_id')->whereIn('status', ['pending', 'awaiting_payment', 'published'])->select('plan_id')->selectRaw('count(*) as n')->groupBy('plan_id')->pluck('n', 'plan_id')->all(),
            'settings' => $settings,
            // Plans with a price stay off the form until a card processor is on.
            'unpayable' => ! $payments->available() && $plans->contains(static fn (ListingPlan $plan): bool => $plan->is_active && $plan->price > 0),
        ]);
    }

    public function create(Request $request): View
    {
        $type = $request->string('type')->value();
        abort_unless(in_array($type, Listing::TYPES, true), 404);

        return $this->form(new ListingPlan(['type' => $type, 'price' => 0, 'days' => $type === 'event' ? null : 30, 'photos' => $type === 'classified' ? 6 : 1, 'featured_days' => 0, 'audience' => 'everyone', 'is_active' => true, 'position' => 0]));
    }

    public function store(Request $request, Editions $editions): RedirectResponse
    {
        $type = $request->string('type')->value();
        abort_unless(in_array($type, Listing::TYPES, true), 404);
        ListingPlan::query()->create(['type' => $type, ...$this->validated($request, $type, $editions)]);

        return to_route('admin.listings.plans.index')->with('status', __('listings.plans.saved'));
    }

    public function edit(ListingPlan $listingPlan): View
    {
        return $this->form($listingPlan);
    }

    public function update(Request $request, ListingPlan $listingPlan, Editions $editions): RedirectResponse
    {
        $listingPlan->update($this->validated($request, $listingPlan->type, $editions));

        return to_route('admin.listings.plans.index')->with('status', __('listings.plans.saved'));
    }

    public function destroy(ListingPlan $listingPlan): RedirectResponse
    {
        $listingPlan->delete();

        return to_route('admin.listings.plans.index')->with('status', __('listings.plans.deleted'));
    }

    private function form(ListingPlan $plan): View
    {
        return view('listings.admin.plans.form', ['plan' => $plan, 'type' => $plan->type, 'currency' => config()->string('newsforge.currency')]);
    }

    /** @return array<model-property<ListingPlan>, mixed> */
    private function validated(Request $request, string $type, Editions $editions): array
    {
        $money = ['numeric', 'decimal:0,2', 'min:0', 'max:100000'];
        $default = $editions->default();
        $request->validate([
            'name' => ['required', 'array'],
            'name.'.$default => ['required', 'string', 'max:80'],
            'name.*' => ['nullable', 'string', 'max:80'],
            'description.*' => ['nullable', 'string', 'max:300'],
            'price' => ['required', ...$money],
            'member_price' => ['nullable', ...$money, 'lte:price'],
            'days' => $type === 'event' ? ['nullable'] : ['required', 'integer', 'min:1', 'max:365'],
            'photos' => $type === 'job' ? ['nullable'] : ['required', 'integer', 'min:1', 'max:20'],
            'featured_days' => ['required', 'integer', 'min:0', 'max:90'],
            'audience' => ['required', Rule::in(ListingPlan::AUDIENCES)],
            'max_active' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], collect(['price', 'member_price', 'days', 'photos', 'featured_days', 'audience', 'max_active', 'position'])->mapWithKeys(static fn (string $field): array => [$field => mb_strtolower((string) __('listings.plans.fields.'.$field))])->put('name.'.$default, mb_strtolower((string) __('listings.plans.fields.name')))->all());

        $texts = static fn (string $key): array => array_filter(array_map(static fn (mixed $v): string => is_string($v) ? trim($v) : '', (array) $request->input($key, [])), static fn (string $v): bool => $v !== '');
        $minor = static fn (string $field): int => Money::of($request->string($field)->value(), config()->string('newsforge.currency'), roundingMode: RoundingMode::HalfUp)->getMinorAmount()->toInt();

        return [
            'name' => $texts('name'),
            'description' => $texts('description'),
            'price' => $minor('price'),
            'member_price' => $request->filled('member_price') ? $minor('member_price') : null,
            'days' => $type === 'event' ? null : $request->integer('days'),
            // A job shows the employer's logo, nothing else.
            'photos' => $type === 'job' ? 1 : $request->integer('photos'),
            'featured_days' => $request->integer('featured_days'),
            'audience' => $request->string('audience')->value(),
            'max_active' => $request->filled('max_active') ? $request->integer('max_active') : null,
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'position' => $request->integer('position'),
        ];
    }
}
