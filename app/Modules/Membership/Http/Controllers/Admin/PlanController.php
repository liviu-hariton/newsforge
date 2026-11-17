<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\PlanInterval;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Settings\InvoiceSettings;
use App\Modules\Membership\Settings\MembershipSettings;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Membership → Plans: what readers can buy, at what price per currency and
 * period; and how unpaid renewals are retried. A price change applies to new
 * members only: members keep what they signed up for.
 */
final class PlanController
{
    /** Currencies a plan can be priced in. */
    public const array CURRENCIES = ['RON', 'EUR', 'USD', 'GBP'];

    public function index(MembershipSettings $settings, InvoiceSettings $invoicing): View
    {
        $counts = Membership::query()->toBase()->whereIn('status', [MembershipStatus::Active->value, MembershipStatus::PastDue->value])->selectRaw('plan_id, count(*) as total')->groupBy('plan_id')->pluck('total', 'plan_id')->all();

        return view('membership.admin.plans.index', ['plans' => Plan::query()->orderBy('position')->orderBy('id')->get(), 'members' => $counts, 'settings' => $settings, 'invoicing' => $invoicing]);
    }

    public function create(): View
    {
        return view('membership.admin.plans.form', ['plan' => new Plan(['interval' => PlanInterval::Month, 'interval_count' => 1, 'prices' => [], 'ad_free' => true, 'is_active' => true]), 'currencies' => self::CURRENCIES]);
    }

    public function store(Request $request, Editions $editions): RedirectResponse
    {
        $plan = Plan::query()->create($this->validated($request, $editions));

        return to_route('admin.membership.plans.edit', $plan)->with('status', __('membership.admin.plan_saved'));
    }

    public function edit(Plan $plan): View
    {
        return view('membership.admin.plans.form', ['plan' => $plan, 'currencies' => self::CURRENCIES]);
    }

    public function update(Request $request, Plan $plan, Editions $editions): RedirectResponse
    {
        $plan->update($this->validated($request, $editions));

        return to_route('admin.membership.plans.edit', $plan)->with('status', __('membership.admin.plan_saved'));
    }

    public function invoicing(Request $request, InvoiceSettings $settings): RedirectResponse
    {
        $request->validate(['vat_percent' => ['required', 'numeric', 'between:0,30'], 'line' => ['required', 'string', 'max:200']]);
        $settings->vat_percent = (string) (float) $request->string('vat_percent')->value();
        $settings->line = $request->string('line')->trim()->value();
        $settings->save();

        return back()->with('status', __('membership.admin.settings_saved'));
    }

    public function settings(Request $request, MembershipSettings $settings): RedirectResponse
    {
        $request->validate(['retry_days' => ['required', 'string', 'max:40', 'regex:/^\s*\d{1,2}(\s*,\s*\d{1,2}){0,5}\s*$/'], 'after_failures' => ['required', Rule::in(['cancel', 'pause'])]]);
        $settings->retry_days = (string) preg_replace('/\s+/', '', $request->string('retry_days')->value());
        $settings->after_failures = $request->string('after_failures')->value();
        $settings->save();

        return back()->with('status', __('membership.admin.settings_saved'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Editions $editions): array
    {
        $default = $editions->default();
        $request->validate([
            'name.'.$default => ['required', 'string', 'max:120'],
            'name.*' => ['nullable', 'string', 'max:120'],
            'description.*' => ['nullable', 'string', 'max:500'],
            'benefits.*' => ['nullable', 'string', 'max:2000'],
            'interval' => ['required', Rule::enum(PlanInterval::class)],
            'interval_count' => ['required', 'integer', 'between:1,24'],
            'prices' => ['array'],
            'prices.*' => ['nullable', 'numeric', 'min:0.5', 'max:100000'],
            'position' => ['nullable', 'integer', 'between:0,999'],
        ]);

        $prices = [];

        foreach (self::CURRENCIES as $currency) {
            $value = $request->input('prices.'.$currency);

            if (is_numeric($value)) {
                $prices[$currency] = (int) round((float) $value * 100);
            }
        }

        if ($prices === []) {
            abort(back()->withErrors(['prices' => __('membership.admin.price_needed')])->withInput());
        }

        $texts = static fn (string $key): array => array_filter(array_map(static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null, (array) $request->input($key, [])));
        $benefits = [];

        foreach ($texts('benefits') as $locale => $lines) {
            $benefits[$locale] = array_values(array_filter(array_map(trim(...), preg_split('/\R/', $lines) ?: [])));
        }

        return [
            'name' => $texts('name'),
            'description' => $texts('description'),
            'benefits' => $benefits,
            'interval' => $request->string('interval')->value(),
            'interval_count' => $request->integer('interval_count'),
            'prices' => $prices,
            'ad_free' => $request->boolean('ad_free'),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'position' => $request->integer('position'),
        ];
    }
}
