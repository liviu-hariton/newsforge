@php($timezone = config('app.timezone'))
<x-layouts.admin :title="__('wire.title')">
    <x-slot:subtitle>{{ __('wire.intro') }}</x-slot:subtitle>
    <x-flash />

    @foreach ($sources->filter(fn ($s) => $s->is_active && $s->last_error) as $failing)
        <x-alert tone="warning">{{ __('wire.source_failing', ['name' => $failing->name, 'error' => $failing->errorText()]) }}</x-alert>
    @endforeach

    <form method="GET" action="{{ route('admin.wire.index') }}" class="row g-2 align-items-end mb-3" role="search">
        <div class="col-12 col-md-5">
            <label class="form-label" for="wire-q">{{ __('wire.search') }}</label>
            <input id="wire-q" type="search" name="q" value="{{ $q }}" class="form-control" maxlength="200">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="wire-source">{{ __('wire.source') }}</label>
            <select id="wire-source" name="source" class="form-select">
                <option value="">{{ __('wire.all_sources') }}</option>
                @foreach ($sources as $option)
                    <option value="{{ $option->id }}" @selected($source === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label" for="wire-status">{{ __('wire.status') }}</label>
            <select id="wire-status" name="status" class="form-select">
                @foreach (['new', 'used', 'dismissed', 'all'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ __('wire.statuses.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2"><button type="submit" class="btn w-100">{{ __('wire.filter') }}</button></div>
    </form>

    <section class="card" aria-label="{{ __('wire.title') }}">
        @if ($items->isEmpty())
            <div class="card-body">
                <x-empty-state icon="rss">{{ $sources->isEmpty() ? __('wire.no_sources') : __('wire.none') }}</x-empty-state>
                @if ($sources->isEmpty() && auth()->user()?->can('wire.manage'))
                    <p class="text-center mt-2 mb-0"><a href="{{ route('admin.wire.sources.index') }}" class="btn">{{ __('wire.sources.add') }}</a></p>
                @endif
            </div>
        @else
            <div class="list-group list-group-flush">
                @foreach ($items as $item)
                    <article class="list-group-item">
                        <div class="d-flex flex-wrap align-items-baseline gap-2">
                            <time class="text-secondary small nf-num text-nowrap" datetime="{{ $item->published_at?->toIso8601String() }}">{{ $item->published_at?->timezone($timezone)->translatedFormat('j M, H:i') }}</time>
                            <span class="text-secondary small">{{ $item->source->name }}</span>
                            @if ($item->status === 'used')<x-status-badge tone="success">{{ __('wire.statuses.used') }}</x-status-badge>@elseif ($item->status === 'dismissed')<x-status-badge tone="neutral">{{ __('wire.statuses.dismissed') }}</x-status-badge>@endif
                        </div>
                        <h2 class="h4 mb-1 mt-1"><a href="{{ route('admin.wire.show', $item) }}">{{ $item->headline }}</a></h2>
                        @if ($item->summary)<p class="text-secondary mb-0 small">{{ \Illuminate\Support\Str::limit($item->summary, 220) }}</p>@endif
                    </article>
                @endforeach
            </div>
            @if ($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
        @endif
    </section>
</x-layouts.admin>
