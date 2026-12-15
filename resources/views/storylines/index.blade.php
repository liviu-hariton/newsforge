@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('storylines.admin.title')">
    <x-slot:subtitle>{{ __('storylines.admin.intro') }}</x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="storylines-title">
                <div class="card-header"><h2 class="card-title" id="storylines-title">{{ __('storylines.admin.list') }}</h2></div>
                @if ($storylines->isEmpty())
                    <div class="card-body"><x-empty-state icon="timeline">{{ __('storylines.admin.none') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($storylines as $storyline)
                            <a href="{{ route('admin.storylines.edit', $storyline) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                                <span class="me-auto">
                                    <span class="d-block fw-medium">{{ $storyline->title }}</span>
                                    <span class="d-block text-secondary small nf-num">{{ trans_choice('storylines.admin.stories_count', $counts[$storyline->id] ?? 0, ['count' => $counts[$storyline->id] ?? 0]) }} · {{ __('storylines.admin.changed', ['date' => $storyline->updated_at->timezone($tz)->translatedFormat('j M, H:i')]) }}@if (count($locales) > 1) · {{ strtoupper($storyline->locale) }}@endif</span>
                                </span>
                                <x-status-badge :tone="$storyline->status === 'active' ? 'success' : 'neutral'">{{ __('storylines.admin.statuses.'.$storyline->status) }}</x-status-badge>
                            </a>
                        @endforeach
                    </div>
                    @if ($storylines->hasPages())<div class="card-footer">{{ $storylines->links() }}</div>@endif
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="storyline-new">
                <div class="card-header"><h2 class="card-title" id="storyline-new">{{ __('storylines.admin.add') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.storylines.store') }}" novalidate>
                        @csrf
                        @include('storylines.fields', ['storyline' => null, 'prefix' => 'new'])
                        <button type="submit" class="btn btn-primary w-100">{{ __('storylines.admin.create') }}</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
