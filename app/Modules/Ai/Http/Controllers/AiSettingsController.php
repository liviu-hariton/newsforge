<?php

declare(strict_types=1);

namespace App\Modules\Ai\Http\Controllers;

use App\Modules\Ai\Assistant\GatedAssistant;
use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Data\AiFeatureDefinition;
use App\Modules\Ai\Models\AiCall;
use App\Modules\Ai\Settings\AiSettings;
use App\Modules\Ai\Support\Micros;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverFamily;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Settings → AI: the features with their state, provider and spending; the price table, the currency and how the
 * newsroom writes; what was used in the last 30 days (metadata only).
 */
final readonly class AiSettingsController
{
    public const array CURRENCIES = ['USD', 'EUR', 'RON', 'GBP'];

    public function __construct(private AiSettings $settings, private AiFeatures $features, private GatedAssistant $assistant, private Drivers $drivers) {}

    public function index(): View
    {
        $monthStart = CarbonImmutable::now()->startOfMonth();
        $rows = [];

        foreach ($this->features->all() as $key => $feature) {
            $config = $this->settings->features[$key] ?? [];
            $rows[] = [
                'feature' => $feature,
                'enabled' => $this->assistant->enabled($key),
                'available' => $this->assistant->available($key),
                'routes' => $this->assistant->routes($key),
                'spent' => $this->assistant->spent($key, $monthStart),
                'monthly' => is_array($config) && is_int($config['monthly_budget'] ?? null) ? $config['monthly_budget'] : null,
            ];
        }

        $usage = AiCall::query()->where('created_at', '>=', CarbonImmutable::now()->subDays(30))
            ->selectRaw("feature, count(*) filter (where outcome = 'ok') as answered, count(*) filter (where outcome = 'failed') as failed, count(*) filter (where outcome = 'refused') as refused, coalesce(sum(input_tokens + output_tokens), 0) as tokens, coalesce(sum(cost), 0) as cost")
            ->groupBy('feature')->get()->keyBy('feature');

        return view('ai.admin.index', [
            'rows' => $rows,
            'labels' => array_map(static fn (AiFeatureDefinition $feature): string => $feature->label(), $this->features->all()),
            'usage' => $usage,
            'calls' => AiCall::query()->with('user:id,name')->latest('id')->limit(25)->get(),
            'prices' => $this->settings->prices,
            'currency' => $this->settings->currency,
            'style' => $this->settings->style,
            'glossary' => $this->settings->glossary,
            'providers' => $this->assistant->providersInUse(),
            'integrations' => count($this->drivers->enabled(DriverFamily::Ai)),
            'currencies' => self::CURRENCIES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'currency' => ['required', Rule::in(self::CURRENCIES)],
            'style' => ['nullable', 'string', 'max:4000'],
            'glossary' => ['nullable', 'string', 'max:20000'],
            'prices' => ['array', 'max:100'],
            'prices.*.model' => ['nullable', 'string', 'max:120'],
            'prices.*.input' => ['nullable', 'string', 'max:20'],
            'prices.*.output' => ['nullable', 'string', 'max:20'],
        ]);

        $prices = [];
        $validator = validator($request->all(), []);
        $rows = $request->input('prices', []);

        foreach (is_array($rows) ? $rows : [] as $index => $row) {
            $model = is_array($row) && is_string($row['model'] ?? null) ? trim($row['model']) : '';

            if ($model === '') {
                continue;
            }

            $input = Micros::parse($row['input'] ?? null);
            $output = Micros::parse($row['output'] ?? null);

            if ($input === null || $output === null) {
                $validator->after(static fn (Validator $v): mixed => $v->errors()->add('prices.'.$index.'.input', __('ai.admin.prices.invalid', ['model' => $model])));

                continue;
            }

            $prices[$model] = ['input' => $input, 'output' => $output];
        }

        $validator->validate();

        $this->settings->prices = $prices;
        $this->settings->currency = $request->string('currency')->value();
        $this->settings->style = $request->string('style')->trim()->value();
        $this->settings->glossary = $request->string('glossary')->trim()->value();
        $this->settings->save();
        activity('ai')->causedBy($request->user())->withProperties(['models' => array_keys($prices), 'currency' => $this->settings->currency])->log('ai_settings_saved');

        return to_route('admin.ai.index')->with('status', __('ai.admin.saved'));
    }
}
