@php
    $made = session('syndication_key');
    $names = collect($categories)->mapWithKeys(fn (array $row): array => [$row['term']->id => $row['term']->name]);
    $ninjs = route('syndication.ninjs');
    $rss = route('syndication.rss');
@endphp
<x-layouts.admin :title="__('distribution.syndication.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('distribution.syndication.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('distribution.syndication.intro') }}</x-slot:subtitle>

    <x-flash />

    @if (is_array($made))
        <x-alert tone="success">
            <p class="mb-2">{{ __('distribution.syndication.key_made', ['name' => $made['name']]) }}</p>
            <div class="input-group">
                <input id="new-partner-key" type="text" class="form-control font-monospace" value="{{ $made['plain'] }}" readonly aria-label="{{ $made['name'] }}">
                <button type="button" class="btn" data-nf-copy="#new-partner-key" data-nf-copied="{{ __('api.admin.keys.copied') }}">
                    <x-icon name="copy" class="me-1" /><span data-nf-copy-label aria-live="polite">{{ __('api.admin.keys.copy') }}</span>
                </button>
            </div>
        </x-alert>
    @endif

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="partners-title">
                <div class="card-header"><h2 class="card-title" id="partners-title">{{ __('distribution.syndication.partners') }}</h2></div>
                @if ($partners->isEmpty())
                    <div class="card-body"><x-empty-state icon="rss">{{ __('distribution.syndication.none') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($partners as $partner)
                            <details class="list-group-item" @if ($errors->any() && old('partner') == $partner->id) open @endif>
                                <summary class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-medium me-auto">{{ $partner->name }}</span>
                                    @if ($partner->full_text)<x-status-badge tone="info">{{ __('distribution.syndication.full_text_badge') }}</x-status-badge>@endif
                                    @if ($partner->is_active)
                                        <x-status-badge tone="success">{{ __('distribution.syndication.on') }}</x-status-badge>
                                    @else
                                        <x-status-badge tone="neutral">{{ __('distribution.syndication.off') }}</x-status-badge>
                                    @endif
                                    <span class="text-secondary small nf-num">{{ $partner->last_used_at ? __('distribution.syndication.usage', ['count' => number_format($partner->requests, 0, ',', '.'), 'when' => $partner->last_used_at->diffForHumans()]) : __('distribution.syndication.unused') }}</span>
                                </summary>
                                <div class="pt-3">
                                    <p class="small text-secondary mb-2">
                                        <span class="font-monospace">{{ $partner->key_hint }}…</span> ·
                                        {{ $partner->category_ids ? collect($partner->category_ids)->map(fn (int $id) => $names[$id] ?? '#'.$id)->join(', ') : __('distribution.syndication.all_sections') }}
                                    </p>
                                    <form method="POST" action="{{ route('admin.syndication.update', $partner) }}" id="partner-{{ $partner->id }}" novalidate>
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="partner" value="{{ $partner->id }}">
                                        @include('distribution.syndication.fields', ['partner' => $partner, 'prefix' => 'p'.$partner->id])
                                        <x-form.switch name="is_active" id="p{{ $partner->id }}-active" :label="__('distribution.syndication.active')" :checked="$partner->is_active" />
                                    </form>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn btn-primary" form="partner-{{ $partner->id }}">{{ __('distribution.syndication.save') }}</button>
                                        <button type="submit" class="btn" form="key-{{ $partner->id }}">{{ __('distribution.syndication.new_key') }}</button>
                                        <x-delete-button :action="route('admin.syndication.destroy', $partner)" :name="$partner->name"
                                            :question="__('distribution.syndication.remove_confirm', ['name' => $partner->name])" :confirm="__('distribution.syndication.remove')" />
                                    </div>
                                    <form method="POST" action="{{ route('admin.syndication.key', $partner) }}" id="key-{{ $partner->id }}" hidden>@csrf</form>
                                </div>
                            </details>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="col-12 col-xl-4">
            <section class="card mb-3" aria-labelledby="partner-new">
                <div class="card-header"><h2 class="card-title" id="partner-new">{{ __('distribution.syndication.add') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.syndication.store') }}" novalidate>
                        @csrf
                        <x-form.field name="name" id="new-partner-name" :label="__('distribution.syndication.name')" :value="old('partner') ? null : old('name')" maxlength="120" required />
                        @include('distribution.syndication.fields', ['partner' => null, 'prefix' => 'new'])
                        <button type="submit" class="btn btn-primary w-100">{{ __('distribution.syndication.create') }}</button>
                    </form>
                </div>
            </section>
            <section class="card" aria-labelledby="partner-feeds">
                <div class="card-header"><h2 class="card-title" id="partner-feeds">{{ __('distribution.syndication.feeds') }}</h2></div>
                <div class="card-body">
                    <p class="text-secondary small">{{ __('distribution.syndication.feeds_help') }}</p>
                    <dl class="small mb-0">
                        <dt>ninjs 3.2 (JSON)</dt><dd class="font-monospace text-break">{{ $ninjs }}</dd>
                        <dt>RSS 2.0</dt><dd class="font-monospace text-break mb-0">{{ $rss }}?key=…</dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
