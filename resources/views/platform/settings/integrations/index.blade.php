<x-layouts.admin :title="__('platform.integrations.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('platform.settings.title') => route('admin.settings'), __('platform.integrations.title')]" />
    </x-slot:breadcrumbs>

    <x-flash />
    <div class="row"><p class="col-xl-8 text-secondary mb-4">{{ __('platform.integrations.intro') }}</p></div>

    <div class="row row-cards">
        @foreach ($families as ['family' => $family, 'drivers' => $drivers])
            <div class="col-12 col-lg-4">
                <section class="card h-100" aria-labelledby="family-{{ $family->value }}">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title" id="family-{{ $family->value }}">{{ $family->label() }}</h2>
                            <p class="card-subtitle text-secondary mb-0">{{ __('platform.integrations.family_help.'.$family->value) }}</p>
                        </div>
                    </div>
                    @if ($drivers === [])
                        <div class="card-body text-secondary">{{ __('platform.integrations.none') }}</div>
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($drivers as $driver)
                                @php($integration = $integrations[$family->value.'.'.$driver->key] ?? null)
                                <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                                    <div>
                                        <a href="{{ route('admin.settings.integrations.edit', [$family->value, $driver->key]) }}" class="fw-medium text-reset">{{ $driver->name }}</a>
                                        @if ($driver->demo)<div class="text-secondary small">{{ __('platform.integrations.demo_note') }}</div>@endif
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                                        @if ($integration?->is_enabled)
                                            <x-status-badge tone="success">{{ __('platform.integrations.enabled') }}</x-status-badge>
                                            @if ($integration->is_default)<x-status-badge tone="primary">{{ __('platform.integrations.default') }}</x-status-badge>@endif
                                            @if ($integration->sandbox)<x-status-badge tone="warning">{{ __('platform.integrations.sandbox') }}</x-status-badge>@endif
                                        @else
                                            <x-status-badge tone="neutral" icon="player-pause">{{ __('platform.integrations.disabled') }}</x-status-badge>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
