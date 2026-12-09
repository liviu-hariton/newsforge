<?php

declare(strict_types=1);

namespace App\Modules\Ai\Http\Controllers;

use App\Modules\Ai\Assistant\GatedAssistant;
use App\Modules\Ai\Contracts\AiFeatures;
use App\Modules\Ai\Contracts\FeatureBench;
use App\Modules\Ai\Data\AiAnswer;
use App\Modules\Ai\Data\AiFeatureDefinition;
use App\Modules\Ai\Data\AiUnavailable;
use App\Modules\Ai\Settings\AiSettings;
use App\Modules\Ai\Support\Micros;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * One feature: switched on or off, the provider and model it uses with a fallback, its budgets, and the test bench
 * (a try on a sample, allowed before the feature is switched on; the answer is shown once and kept nowhere).
 */
final readonly class AiFeatureController
{
    public function __construct(private AiSettings $settings, private AiFeatures $features, private GatedAssistant $assistant, private Drivers $drivers, private Editions $editions, private Container $container) {}

    public function edit(string $feature): View
    {
        return $this->page($this->definition($feature));
    }

    public function update(Request $request, string $feature): RedirectResponse
    {
        $definition = $this->definition($feature);
        $providers = array_map(static fn (DriverDefinition $d): string => $d->key, $this->drivers->enabled(DriverFamily::Ai));
        $request->validate([
            'enabled' => ['boolean'],
            'provider' => ['nullable', 'string', Rule::in($providers)],
            'model' => ['nullable', 'string', 'max:120'],
            'fallback' => ['nullable', 'string', Rule::in($providers)],
            'fallback_model' => ['nullable', 'string', 'max:120'],
            'daily_budget' => ['nullable', 'string', 'max:20'],
            'monthly_budget' => ['nullable', 'string', 'max:20'],
        ]);

        $daily = $request->filled('daily_budget') ? Micros::parse($request->input('daily_budget')) : null;
        $monthly = $request->filled('monthly_budget') ? Micros::parse($request->input('monthly_budget')) : null;
        $config = [
            'enabled' => $request->boolean('enabled'),
            'provider' => $request->string('provider')->trim()->value(),
            'model' => $request->string('model')->trim()->value(),
            'fallback' => $request->string('fallback')->trim()->value(),
            'fallback_model' => $request->string('fallback_model')->trim()->value(),
            'daily_budget' => $daily,
            'monthly_budget' => $monthly,
        ];

        $validator = validator($request->all(), []);
        $validator->after(function (Validator $v) use ($request, $daily, $monthly, $config): void {
            foreach (['daily_budget' => $daily, 'monthly_budget' => $monthly] as $field => $value) {
                if ($request->filled($field) && $value === null) {
                    $v->errors()->add($field, __('ai.admin.feature.budget_invalid'));
                }
            }

            if ($config['enabled'] && $config['provider'] === '') {
                $v->errors()->add('provider', __('ai.admin.feature.provider_needed'));
            }

            // A model for every real provider chosen (the demo provider needs none).
            foreach (['provider' => 'model', 'fallback' => 'fallback_model'] as $provider => $model) {
                $definition = $config[$provider] !== '' ? $this->drivers->definition(DriverFamily::Ai, (string) $config[$provider]) : null;

                if ($definition instanceof DriverDefinition && ! $definition->demo && $config[$model] === '') {
                    $v->errors()->add($model, __('ai.admin.feature.model_needed'));
                }
            }
        });
        $validator->validate();

        $features = $this->settings->features;
        $features[$definition->key] = $config;
        $this->settings->features = $features;
        $this->settings->save();
        activity('ai')->causedBy($request->user())->withProperties(['feature' => $definition->key, 'enabled' => $config['enabled'], 'provider' => $config['provider'], 'model' => $config['model']])->log('ai_feature_saved');

        return to_route('admin.ai.features.edit', $definition->key)->with('status', __('ai.admin.feature.saved'));
    }

    public function bench(Request $request, string $feature): View
    {
        $definition = $this->definition($feature);
        abort_if($definition->bench === null, 404);
        $request->validate([
            'sample' => ['required', 'string', 'max:20000'],
            'locale' => ['required', Rule::in($this->editions->enabled())],
        ]);

        $bench = $this->container->make($definition->bench);
        abort_unless($bench instanceof FeatureBench, 404);
        $user = $request->user();

        try {
            $answer = $this->assistant->ask($definition->key, $bench->request($request->string('sample')->value(), $request->string('locale')->value()), is_numeric($user?->getAuthIdentifier()) ? (int) $user->getAuthIdentifier() : null, bench: true);
            $error = null;
        } catch (AiUnavailable $unavailable) {
            $answer = null;
            $error = $unavailable->getMessage();
        }

        return $this->page($definition, $answer, $error);
    }

    private function page(AiFeatureDefinition $definition, ?AiAnswer $answer = null, ?string $error = null): View
    {
        $config = $this->settings->features[$definition->key] ?? [];
        $config = is_array($config) ? $config : [];

        return view('ai.admin.feature', [
            'feature' => $definition,
            'config' => $config,
            'providers' => $this->drivers->enabled(DriverFamily::Ai),
            'routes' => $this->assistant->routes($definition->key),
            'enabled' => $this->assistant->enabled($definition->key),
            'spentToday' => $this->assistant->spent($definition->key, CarbonImmutable::now()->startOfDay()),
            'spentMonth' => $this->assistant->spent($definition->key, CarbonImmutable::now()->startOfMonth()),
            'currency' => $this->settings->currency,
            'prices' => $this->settings->prices,
            'editions' => $this->editions->enabled(),
            'answer' => $answer,
            'error' => $error,
        ]);
    }

    private function definition(string $feature): AiFeatureDefinition
    {
        $definition = $this->features->find($feature);
        abort_unless($definition instanceof AiFeatureDefinition, 404);

        return $definition;
    }
}
