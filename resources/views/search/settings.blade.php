@php($chosen = old('driver', $driver->value))
<x-layouts.admin :title="__('search.settings.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('search.settings.title')]" />
    </x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('search.settings.intro') }}</x-slot:subtitle>

    <x-flash />
    @error('search')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <div class="row row-cards">
        <div class="col-12 col-xl-8 col-xxl-9">
            <form method="POST" action="{{ route('admin.settings.search.update') }}" class="card" id="search-form" novalidate x-data="{ driver: @js($chosen) }">
                @csrf
                <div class="card-body">
                    <fieldset class="mb-4">
                        <legend class="form-label">{{ __('search.settings.where') }}</legend>
                        <div class="row g-3">
                            @foreach ($drivers as $option)
                                <div class="col-12 col-lg-6">
                                    <label class="form-selectgroup-item w-100 h-100">
                                        <input type="radio" name="driver" value="{{ $option->value }}" class="form-selectgroup-input" x-model="driver" @checked($chosen === $option->value)>
                                        <span class="form-selectgroup-label d-flex align-items-start gap-3 p-3 h-100 text-start">
                                            <span class="form-selectgroup-check flex-shrink-0 mt-1"></span>
                                            <span>
                                                <span class="d-flex align-items-center gap-2 fw-semibold text-body"><x-icon :name="$option->value === 'postgres' ? 'database' : 'server-2'" :size="20" />{{ $option->label() }}</span>
                                                <span class="d-block text-secondary fw-normal mt-1">{{ __('search.settings.driver_help.'.$option->value) }}</span>
                                            </span>
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('driver')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </fieldset>

                    <div x-show="driver === 'typesense'" x-cloak>
                        <fieldset>
                            <legend class="h4 mb-3">{{ __('search.settings.cluster') }}</legend>
                            <div class="row">
                                <div class="col-lg-6">
                                    <x-form.field name="nodes" type="textarea" rows="3" :label="__('search.settings.fields.nodes')" :value="implode(PHP_EOL, $settings->nodes)" class="font-monospace" placeholder="https://" autocomplete="off" spellcheck="false" required :help="__('search.settings.nodes_help')" />
                                </div>
                                <div class="col-lg-6">
                                    <x-form.field name="api_key" type="password" :label="__('search.settings.fields.api_key')" class="font-monospace" autocomplete="new-password" :required="! $hasKey" :placeholder="$hasKey ? __('search.settings.saved_placeholder') : null" :help="$hasKey ? __('search.settings.key_saved').' '.__('search.settings.key_help') : __('search.settings.key_help')" />
                                </div>
                                <div class="col-sm-7 col-lg-6"><x-form.field name="collection" :label="__('search.settings.fields.collection')" :value="$settings->collection" class="font-monospace" autocomplete="off" spellcheck="false" required :help="__('search.settings.collection_help')" /></div>
                                <div class="col-sm-5 col-lg-3"><x-form.field name="timeout" type="number" step="0.5" min="0.5" max="10" inputmode="decimal" :label="__('search.settings.fields.timeout')" :value="$settings->timeout" :suffix="__('search.settings.seconds')" required :help="__('search.settings.timeout_help')" /></div>
                            </div>
                        </fieldset>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    <button type="submit" class="btn" formaction="{{ route('admin.settings.search.test') }}" x-show="driver === 'typesense'" x-cloak>{{ __('search.settings.test') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('search.settings.save') }}</button>
                </div>
            </form>
        </div>

        <div class="col-12 col-xl-4 col-xxl-3">
            @if ($report)
                <x-check-report :report="$report" class="mb-3" id="search-report" :title="__('search.settings.report')" :passed="__('search.settings.report_passed')" :failed="__('search.settings.report_failed')" />
            @endif

            <section class="card" aria-labelledby="search-status">
                <div class="card-header">
                    <h2 class="card-title" id="search-status">{{ __('search.settings.status') }}</h2>
                </div>
                <div class="card-body d-flex gap-2">
                    @php($icon = ['live' => ['circle-check', 'text-success'], 'postgres' => ['database', 'text-secondary'], 'building' => ['clock', 'text-warning'], 'down' => ['alert-triangle', 'text-warning']][$state])
                    <x-icon :name="$icon[0]" :size="20" class="{{ $icon[1] }} flex-shrink-0" />
                    <p class="mb-0" role="status">{{ __('search.settings.states.'.$state) }}</p>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between gap-2">
                        <span>{{ __('search.settings.indexed') }}</span>
                        <span class="nf-num fw-medium">{{ number_format($indexed, 0, ',', '.') }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between gap-2">
                        <span>{{ __('search.settings.waiting') }}</span>
                        <span class="nf-num fw-medium">{{ number_format($waiting, 0, ',', '.') }}</span>
                    </li>
                </ul>
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('admin.settings.search.rebuild') }}">
                        @csrf
                        <button type="submit" @class(['btn w-100', 'btn-primary' => $state === 'building'])><x-icon name="refresh" :size="18" class="me-1" />{{ $state === 'building' ? __('search.settings.build') : __('search.settings.rebuild') }}</button>
                    </form>
                    <p class="form-text">{{ __('search.settings.rebuild_help') }}</p>
                    <p class="form-text mb-0">{{ __('search.settings.rebuild_command', ['command' => 'php artisan search:rebuild']) }}</p>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
