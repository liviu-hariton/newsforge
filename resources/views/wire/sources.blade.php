@php($timezone = config('app.timezone'))
<x-layouts.admin :title="__('wire.sources.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('platform.menu.settings') => route('admin.settings'), __('wire.sources.title')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ __('wire.sources.intro') }}</x-slot:subtitle>
    <x-flash />
    @error('source')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="sources-title">
                <div class="card-header"><h2 class="card-title" id="sources-title">{{ __('wire.sources.list') }}</h2></div>
                @if ($sources->isEmpty())
                    <div class="card-body"><x-empty-state icon="rss">{{ __('wire.sources.none') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($sources as $source)
                            <details class="list-group-item" @if ($errors->any() && (int) old('source_id') === $source->id) open @endif>
                                <summary class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-medium me-auto">{{ $source->name }}</span>
                                    <span class="text-secondary small">{{ __('wire.sources.formats.'.$source->format) }}</span>
                                    @if (! $source->is_active)
                                        <x-status-badge tone="neutral">{{ __('wire.sources.off') }}</x-status-badge>
                                    @elseif ($source->last_error)
                                        <x-status-badge tone="danger">{{ __('wire.sources.failing') }}</x-status-badge>
                                    @else
                                        <x-status-badge tone="success">{{ __('wire.sources.on') }}</x-status-badge>
                                    @endif
                                    <span class="text-secondary small nf-num">{{ trans_choice('wire.sources.new_count', $counts[$source->id] ?? 0, ['count' => $counts[$source->id] ?? 0]) }}</span>
                                </summary>
                                <div class="pt-3">
                                    <p class="small text-secondary mb-2">
                                        {{ $source->last_success_at ? __('wire.sources.last_read', ['when' => $source->last_success_at->diffForHumans()]) : __('wire.sources.never_read') }}
                                        @if ($source->last_error) · <span class="text-danger">{{ $source->errorText() }}</span>@endif
                                    </p>
                                    <form method="POST" action="{{ route('admin.wire.sources.update', $source) }}" id="source-{{ $source->id }}" novalidate>
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="source_id" value="{{ $source->id }}">
                                        @include('wire.source-fields', ['source' => $source, 'prefix' => 's'.$source->id])
                                        <x-form.switch name="is_active" id="s{{ $source->id }}-active" :label="__('wire.sources.active')" :checked="$source->is_active" />
                                    </form>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn btn-primary" form="source-{{ $source->id }}">{{ __('wire.sources.save') }}</button>
                                        <button type="submit" class="btn" form="poll-{{ $source->id }}">{{ __('wire.sources.poll') }}</button>
                                        <x-delete-button :action="route('admin.wire.sources.destroy', $source)" :name="$source->name"
                                            :question="__('wire.sources.remove_confirm', ['name' => $source->name])" :confirm="__('wire.sources.remove')" />
                                    </div>
                                    <form method="POST" action="{{ route('admin.wire.sources.poll', $source) }}" id="poll-{{ $source->id }}" hidden>@csrf</form>
                                </div>
                            </details>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="source-new">
                <div class="card-header"><h2 class="card-title" id="source-new">{{ __('wire.sources.add') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.wire.sources.store') }}" novalidate>
                        @csrf
                        @include('wire.source-fields', ['source' => null, 'prefix' => 'new'])
                        <button type="submit" class="btn btn-primary w-100">{{ __('wire.sources.create') }}</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
