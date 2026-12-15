@php
    $timezone = config('app.timezone');
    $headline = $snapshot['headline'] ?? '#'.$takedown->article_id;
@endphp
<x-layouts.admin :title="$headline">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.takedown.archive') => route('admin.content.legal.index'), $headline]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>
        <span class="font-monospace">#{{ $takedown->article_id }}</span> ·
        @if ($takedown->isActive())
            <x-status-badge tone="danger">{{ __('content.takedown.active') }}</x-status-badge>
        @else
            <x-status-badge tone="neutral">{{ __('content.takedown.lifted_badge') }}</x-status-badge>
        @endif
        · <a href="{{ route('admin.content.articles.edit', $takedown->article_id) }}">{{ __('content.takedown.story') }}</a>
    </x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="legal-original">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="legal-original">{{ __('content.takedown.original') }}</h2>
                        <p class="card-subtitle">{{ __('content.takedown.original_help') }}</p>
                    </div>
                </div>
                <div class="card-body nf-legal-copy">
                    <h3 class="h2">{{ $headline }}</h3>
                    @if (! empty($snapshot['subheadline']))<p class="h4 fw-normal">{{ $snapshot['subheadline'] }}</p>@endif
                    @if (! empty($snapshot['standfirst']))<p class="lead">{{ $snapshot['standfirst'] }}</p>@endif
                    <p class="text-secondary small">{{ implode(' · ', array_filter([
                        implode(', ', (array) ($snapshot['authors'] ?? [])),
                        empty($snapshot['published_at']) ? '' : \Carbon\CarbonImmutable::parse($snapshot['published_at'])->timezone($timezone)->translatedFormat('j M Y, H:i'),
                    ])) }}</p>
                    <div class="nf-legal-copy__body">{!! $html !!}</div>
                </div>
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <section class="card mb-3" aria-labelledby="legal-details">
                <div class="card-header"><h2 class="card-title" id="legal-details">{{ __('content.takedown.details') }}</h2></div>
                <div class="card-body">
                    <dl class="nf-facts small mb-0">
                        <dt>{{ __('content.takedown.reason') }}</dt><dd>{{ $takedown->reason->label() }}</dd>
                        @if ($takedown->reference)<dt>{{ __('content.takedown.reference') }}</dt><dd>{{ $takedown->reference }}</dd>@endif
                        <dt>{{ __('content.takedown.when') }}</dt><dd class="nf-num">{{ $takedown->created_at->timezone($timezone)->translatedFormat('j M Y, H:i') }}</dd>
                        <dt>{{ __('content.takedown.by') }}</dt><dd>{{ $takedown->taker?->name ?? '—' }}</dd>
                        @if ($takedown->url)<dt>{{ __('content.takedown.address') }}</dt><dd class="font-monospace text-break">{{ $takedown->url }}</dd>@endif
                        <dt>{{ __('content.takedown.notice_shown') }}</dt><dd>{{ $takedown->public_notice ? __('content.takedown.yes') : __('content.takedown.no') }}</dd>
                    </dl>
                    @if ($takedown->note)<p class="small mt-3 mb-0 nf-prewrap">{{ $takedown->note }}</p>@endif
                    @if (! $takedown->isActive())
                        <p class="small text-secondary mt-3 mb-0">{{ __('content.takedown.lifted_on', ['date' => $takedown->lifted_at?->timezone($timezone)->translatedFormat('j M Y, H:i'), 'name' => $takedown->lifter?->name ?? '—', 'note' => $takedown->lift_note]) }}</p>
                    @endif
                </div>
            </section>

            @if ($takedown->isActive())
                <section class="card" aria-labelledby="legal-lift">
                    <div class="card-header"><h2 class="card-title" id="legal-lift">{{ __('content.takedown.lift') }}</h2></div>
                    <div class="card-body">
                        <p class="small text-secondary">{{ __('content.takedown.lift_help') }}</p>
                        <form method="POST" action="{{ route('admin.content.legal.lift', $takedown) }}" novalidate>
                            @csrf
                            <x-form.field name="lift_note" type="textarea" rows="3" :label="__('content.takedown.lift_note')" maxlength="5000" required />
                            <button type="submit" class="btn w-100">{{ __('content.takedown.lift_submit') }}</button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-layouts.admin>
