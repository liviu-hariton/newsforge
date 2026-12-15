@php($newsroomName = resolve(\App\Modules\Platform\Contracts\Newsroom::class)->identity()->name)
<x-layouts.admin :title="__('podcasts.admin.title')">
    <x-slot:subtitle>{{ __('podcasts.admin.intro') }}</x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="shows-title">
                <div class="card-header"><h2 class="card-title" id="shows-title">{{ __('podcasts.admin.shows') }}</h2></div>
                @if ($podcasts->isEmpty())
                    <div class="card-body"><x-empty-state icon="microphone">{{ __('podcasts.admin.none') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($podcasts as $podcast)
                            <a href="{{ route('admin.podcasts.edit', $podcast) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                                @if ($podcast->coverUrl())
                                    <img src="{{ $podcast->coverUrl() }}" alt="" width="48" height="48" class="rounded" loading="lazy">
                                @else
                                    <span class="avatar avatar-md" aria-hidden="true"><x-icon name="microphone" /></span>
                                @endif
                                <span class="me-auto">
                                    <span class="d-block fw-medium">{{ $podcast->title }}</span>
                                    <span class="d-block text-secondary small">{{ trans_choice('podcasts.admin.episodes_count', $podcast->episodes_count, ['count' => $podcast->episodes_count]) }} · {{ __('podcasts.admin.published_count', ['count' => $podcast->published_count]) }}</span>
                                </span>
                                @unless ($podcast->is_active)<x-status-badge tone="neutral">{{ __('podcasts.admin.off') }}</x-status-badge>@endunless
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="show-new">
                <div class="card-header"><h2 class="card-title" id="show-new">{{ __('podcasts.admin.add') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.podcasts.store') }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        @include('podcasts.show-fields', ['podcast' => null, 'prefix' => 'new'])
                        <button type="submit" class="btn btn-primary w-100">{{ __('podcasts.admin.create') }}</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
