<x-layouts.admin :title="$episode->title">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('podcasts.admin.title') => route('admin.podcasts.index'), $podcast->title => route('admin.podcasts.edit', $podcast), $episode->title]" /></x-slot:breadcrumbs>
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="episode-edit">
                <div class="card-header"><h2 class="card-title" id="episode-edit">{{ __('podcasts.episode.edit') }}</h2></div>
                <div class="card-body">
                    <audio controls preload="none" class="w-100 mb-3" src="{{ route('admin.podcasts.episodes.audio', [$podcast, $episode]) }}">{{ __('podcasts.public.no_audio') }}</audio>
                    <form method="POST" action="{{ route('admin.podcasts.episodes.update', [$podcast, $episode]) }}" id="episode-form" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')
                        @include('podcasts.episode-fields', ['prefix' => 'ep'])
                    </form>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" form="episode-form">{{ __('podcasts.episode.create') }}</button>
                        <x-delete-button :action="route('admin.podcasts.episodes.destroy', [$podcast, $episode])" :name="$episode->title" :question="__('podcasts.episode.remove_confirm', ['title' => $episode->title])" :confirm="__('podcasts.episode.remove')" />
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
