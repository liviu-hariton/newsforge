@php
    use App\Modules\Ai\Support\Micros;
    $value = static fn (string $key): string => is_string($config[$key] ?? null) ? $config[$key] : '';
    $budget = static fn (string $key): string => Micros::input(is_int($config[$key] ?? null) ? $config[$key] : null);
    $budgeted = is_int($config['daily_budget'] ?? null) || is_int($config['monthly_budget'] ?? null);
    $unpriced = $budgeted ? array_values(array_filter($routes, static fn (array $route): bool => $route[0] !== 'demo' && ! isset($prices[$route[1]]))) : [];
@endphp
<x-layouts.admin :title="$feature->label()">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('ai.admin.title') => route('admin.ai.index'), $feature->label()]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $feature->help() }}</x-slot:subtitle>

    <x-flash />
    @foreach ($unpriced as [, $model])
        <x-alert tone="warning">{{ __('ai.admin.feature.no_price', ['model' => $model]) }}</x-alert>
    @endforeach
    @if ($providers === [])
        <x-alert tone="info">
            {{ __('ai.admin.no_integrations') }}
            <a href="{{ route('admin.settings.integrations.index') }}" class="alert-link ms-1">{{ __('ai.admin.integrations_link') }}</a>
        </x-alert>
    @endif

    <div class="row row-cards">
        <div class="col-12 col-xl-6">
            <form method="POST" action="{{ route('admin.ai.features.update', $feature->key) }}" class="card" novalidate>
                @csrf
                @method('PUT')
                <div class="card-body">
                    <x-form.switch name="enabled" :label="__('ai.admin.feature.enabled')" :help="__('ai.admin.feature.enabled_help')" :checked="$enabled" />

                    <div class="row mt-3">
                        <div class="col-12 col-md-5">
                            <x-form.field name="provider" type="select" :label="__('ai.admin.feature.provider')" :help="__('ai.admin.feature.provider_help')">
                                <option value="">{{ __('ai.admin.feature.none') }}</option>
                                @foreach ($providers as $provider)
                                    <option value="{{ $provider->key }}" @selected(old('provider', $value('provider')) === $provider->key)>{{ $provider->name }}</option>
                                @endforeach
                            </x-form.field>
                        </div>
                        <div class="col-12 col-md-7">
                            <x-form.field name="model" :label="__('ai.admin.feature.model')" :value="$value('model')" :help="__('ai.admin.feature.model_help.'.$feature->tier)" maxlength="120" class="font-monospace" autocomplete="off" spellcheck="false" />
                        </div>
                        <div class="col-12 col-md-5">
                            <x-form.field name="fallback" type="select" :label="__('ai.admin.feature.fallback')" :help="__('ai.admin.feature.fallback_help')">
                                <option value="">{{ __('ai.admin.feature.none') }}</option>
                                @foreach ($providers as $provider)
                                    <option value="{{ $provider->key }}" @selected(old('fallback', $value('fallback')) === $provider->key)>{{ $provider->name }}</option>
                                @endforeach
                            </x-form.field>
                        </div>
                        <div class="col-12 col-md-7">
                            <x-form.field name="fallback_model" :label="__('ai.admin.feature.fallback_model')" :value="$value('fallback_model')" maxlength="120" class="font-monospace" autocomplete="off" spellcheck="false" />
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-6">
                            <x-form.field name="daily_budget" :label="__('ai.admin.feature.daily_budget')" :value="$budget('daily_budget')" :suffix="$currency" inputmode="decimal" maxlength="20" class="nf-num" />
                        </div>
                        <div class="col-12 col-md-6">
                            <x-form.field name="monthly_budget" :label="__('ai.admin.feature.monthly_budget')" :value="$budget('monthly_budget')" :suffix="$currency" inputmode="decimal" maxlength="20" class="nf-num" />
                        </div>
                    </div>
                    <p class="form-text mt-n2">{{ __('ai.admin.feature.budget_help', ['currency' => $currency]) }}</p>
                    <p class="text-secondary small mb-0 nf-num">{{ __('ai.admin.feature.spent', ['today' => Micros::format($spentToday, $currency), 'month' => Micros::format($spentMonth, $currency)]) }}</p>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.ai.index') }}" class="btn btn-link">{{ __('platform.confirm.cancel') }}</a>
                    <button type="submit" class="btn btn-primary">{{ __('ai.admin.feature.save') }}</button>
                </div>
            </form>
        </div>

        @if ($feature->bench !== null)
            <div class="col-12 col-xl-6">
                <section class="card" aria-labelledby="ai-bench">
                    <div class="card-header d-block">
                        <h2 class="card-title" id="ai-bench">{{ __('ai.admin.feature.bench.title') }}</h2>
                        <p class="text-secondary small mb-0 mt-1">{{ __('ai.admin.feature.bench.text') }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.ai.features.bench', $feature->key) }}" class="card-body" novalidate>
                        @csrf
                        <x-form.field name="sample" type="textarea" rows="8" :label="__('ai.admin.feature.bench.sample')" :help="__('ai.admin.feature.bench.sample_help')" required maxlength="20000" />
                        <div class="d-flex flex-wrap align-items-end gap-3">
                            @if (count($editions) > 1)
                                <div class="flex-grow-1">
                                    <x-form.field name="locale" type="select" :label="__('ai.admin.feature.bench.locale')" required>
                                        @foreach ($editions as $edition)
                                            <option value="{{ $edition }}" @selected(old('locale') === $edition)>{{ strtoupper($edition) }}</option>
                                        @endforeach
                                    </x-form.field>
                                </div>
                            @else
                                <input type="hidden" name="locale" value="{{ $editions[0] ?? app()->getLocale() }}">
                            @endif
                            <button type="submit" class="btn btn-primary mb-3" @disabled($routes === [])><x-icon name="nf-ai" class="me-1" />{{ __('ai.admin.feature.bench.try') }}</button>
                        </div>

                        @if ($error)
                            <x-alert tone="danger" class="mb-0">{{ $error }}</x-alert>
                        @elseif ($answer)
                            <div class="nf-bench" aria-live="polite">
                                <h3 class="h5">{{ __('ai.admin.feature.bench.answer') }}</h3>
                                @if ($answer->demo)<p class="text-secondary small">{{ __('ai.admin.feature.bench.demo') }}</p>@endif
                                @if (is_array($answer->structured))
                                    @foreach ($answer->structured as $field => $items)
                                        <h4 class="h6 text-secondary mt-3 mb-1">{{ $feature->answerLabel((string) $field) }}</h4>
                                        <ul class="mb-0">
                                            @foreach ((array) $items as $item)<li>{{ is_scalar($item) ? $item : json_encode($item, JSON_UNESCAPED_UNICODE) }}</li>@endforeach
                                        </ul>
                                    @endforeach
                                @else
                                    <p class="mb-0" style="white-space: pre-wrap">{{ $answer->text }}</p>
                                @endif
                                <p class="text-secondary small mt-3 mb-0 nf-num">{{ __('ai.admin.feature.bench.meta', ['provider' => $answer->provider, 'model' => $answer->model, 'tokens' => number_format($answer->inputTokens + $answer->outputTokens, 0, ',', '.'), 'cost' => $answer->cost === null ? '—' : Micros::format($answer->cost, $currency), 'ms' => $answer->milliseconds]) }}</p>
                            </div>
                        @endif
                    </form>
                </section>
            </div>
        @endif
    </div>
</x-layouts.admin>
