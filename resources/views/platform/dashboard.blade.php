{{--
    The admin's first page. Each module adds figures, alerts and panels
    (Platform\Contracts\Dashboard); people see only what their permissions allow.
--}}
<x-layouts.admin :title="__('platform.dashboard.title')">
    <x-slot:subtitle>{{ \Illuminate\Support\Str::ucfirst($today) }}</x-slot:subtitle>
    <x-flash />

    @if ($content->isEmpty())
        <div class="card">
            <div class="card-body">
                <x-empty-state icon="layout-dashboard" :heading="__('platform.dashboard.empty_heading')">
                    {{ __('platform.dashboard.empty_text') }}
                </x-empty-state>
            </div>
        </div>
    @else
        @if ($content->tiles !== [])
            <section class="row row-cards mb-3" aria-label="{{ __('platform.dashboard.figures') }}">
                @foreach ($content->tiles as $tile)
                    <div class="col-sm-6 col-xl-3">
                        @include('platform.dashboard.tile', ['tile' => $tile, 'id' => 'nf-tile-'.$loop->index])
                    </div>
                @endforeach
            </section>
        @endif

        @if ($content->alerts !== [])
            <section class="nf-dash-alerts mb-3" aria-label="{{ __('platform.dashboard.alerts') }}">
                @foreach ($content->alerts as $alert)
                    @include('platform.dashboard.alert', ['alert' => $alert])
                @endforeach
            </section>
        @endif

        <div class="row row-cards">
            @foreach ([\App\Modules\Platform\Data\DashboardPanel::MAIN => 'col-lg-7', \App\Modules\Platform\Data\DashboardPanel::SIDE => 'col-lg-5'] as $column => $width)
                @if ($content->column($column) !== [])
                    <div class="col-12 {{ $width }} d-flex flex-column gap-3">
                        @foreach ($content->column($column) as $panel)
                            <section class="card" aria-labelledby="nf-panel-{{ $column }}-{{ $loop->index }}">
                                <div class="card-header">
                                    <h2 class="card-title" id="nf-panel-{{ $column }}-{{ $loop->index }}">{{ $panel->title }}</h2>
                                    @if ($panel->url)
                                        <div class="card-actions"><a href="{{ $panel->url }}" class="small">{{ $panel->linkLabel ?? __('platform.dashboard.see_all') }}</a></div>
                                    @endif
                                </div>
                                @include($panel->view, $panel->data)
                            </section>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</x-layouts.admin>
