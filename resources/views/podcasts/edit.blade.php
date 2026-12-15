@php
    $newsroomName = resolve(\App\Modules\Platform\Contracts\Newsroom::class)->identity()->name;
    $tz = config('app.timezone');
@endphp
<x-layouts.admin :title="$podcast->title">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('podcasts.admin.title') => route('admin.podcasts.index'), $podcast->title]" /></x-slot:breadcrumbs>
    <x-flash />
    @unless ($podcast->cover_path)<x-alert tone="warning">{{ __('podcasts.admin.cover_missing') }}</x-alert>@endunless

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card mb-3" aria-labelledby="feed-title">
                <div class="card-header"><h2 class="card-title" id="feed-title">{{ __('podcasts.admin.feed') }}</h2></div>
                <div class="card-body">
                    <div class="input-group mb-2">
                        <input id="podcast-feed" type="text" class="form-control font-monospace" value="{{ $podcast->feedUrl() }}" readonly aria-label="{{ __('podcasts.admin.feed') }}" aria-describedby="podcast-feed-help">
                        <button type="button" class="btn" data-nf-copy="#podcast-feed" data-nf-copied="{{ __('podcasts.public.copied') }}">
                            <x-icon name="copy" class="me-1" /><span data-nf-copy-label aria-live="polite">{{ __('podcasts.public.copy') }}</span>
                        </button>
                    </div>
                    <p class="form-text mb-2" id="podcast-feed-help">{{ __('podcasts.admin.feed_help') }}</p>
                    <a href="{{ $podcast->url() }}" target="_blank" rel="noopener">{{ __('podcasts.admin.page') }}<x-icon name="external-link" :size="14" class="ms-1" /></a>
                </div>
            </section>

            <section class="card mb-3" aria-labelledby="episodes-title">
                <div class="card-header"><h2 class="card-title" id="episodes-title">{{ __('podcasts.episode.list') }}</h2></div>
                @if ($episodes->isEmpty())
                    <div class="card-body"><x-empty-state icon="headphones">{{ __('podcasts.episode.none') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($episodes as $episode)
                            <a href="{{ route('admin.podcasts.episodes.edit', [$podcast, $episode]) }}" class="list-group-item list-group-item-action d-flex flex-wrap align-items-center gap-2">
                                <span class="me-auto">
                                    <span class="d-block fw-medium">{{ $episode->title }}</span>
                                    <span class="d-block text-secondary small nf-num">
                                        {{ $episode->published_at?->timezone($tz)->translatedFormat('j M Y, H:i') }}@if ($episode->duration()) · {{ $episode->duration() }}@endif
                                    </span>
                                </span>
                                @if ($episode->published_at === null)
                                    <x-status-badge tone="neutral">{{ __('podcasts.episode.status.draft') }}</x-status-badge>
                                @elseif (! $episode->isLive())
                                    <x-status-badge tone="pending">{{ __('podcasts.episode.status.scheduled') }}</x-status-badge>
                                @else
                                    <x-status-badge tone="success">{{ __('podcasts.episode.status.live') }}</x-status-badge>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    @if ($episodes->hasPages())<div class="card-footer">{{ $episodes->links() }}</div>@endif
                @endif
            </section>

            <section class="card" aria-labelledby="episode-new">
                <div class="card-header"><h2 class="card-title" id="episode-new">{{ __('podcasts.episode.add') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.podcasts.episodes.store', $podcast) }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        @include('podcasts.episode-fields', ['episode' => null, 'prefix' => 'ep'])
                        <button type="submit" class="btn btn-primary"><x-icon name="upload" class="me-1" />{{ __('podcasts.episode.create') }}</button>
                    </form>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="show-settings">
                <div class="card-header"><h2 class="card-title" id="show-settings">{{ __('podcasts.admin.settings') }}</h2></div>
                <div class="card-body">
                    @if ($podcast->coverUrl())<img src="{{ $podcast->coverUrl() }}" alt="" width="160" height="160" class="rounded mb-3">@endif
                    <form method="POST" action="{{ route('admin.podcasts.update', $podcast) }}" id="show-form" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')
                        @include('podcasts.show-fields', ['prefix' => 'show'])
                    </form>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" form="show-form">{{ __('podcasts.admin.save') }}</button>
                        <x-delete-button :action="route('admin.podcasts.destroy', $podcast)" :name="$podcast->title" :question="__('podcasts.admin.remove_confirm', ['title' => $podcast->title])" :confirm="__('podcasts.admin.remove')" />
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
