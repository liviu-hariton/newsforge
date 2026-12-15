@php($tz = config('app.timezone'))
<x-layouts.admin :title="$storyline->title">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('storylines.admin.title') => route('admin.storylines.index'), $storyline->title]" /></x-slot:breadcrumbs>
    <x-slot:actions>
        @if ($live)
            <a href="{{ $storyline->url() }}" class="btn" target="_blank" rel="noopener"><x-icon name="external-link" class="me-1" />{{ __('storylines.admin.view') }}</a>
        @endif
    </x-slot:actions>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-7">
            <section class="card mb-3" aria-labelledby="stories-title">
                <div class="card-header"><h2 class="card-title" id="stories-title">{{ __('storylines.admin.stories') }}</h2></div>
                <div class="card-body border-bottom">
                    <form method="POST" action="{{ route('admin.storylines.attach', $storyline) }}" class="d-flex gap-2 align-items-start">
                        @csrf
                        <div>
                            <label class="visually-hidden" for="attach-id">{{ __('storylines.admin.attach_label') }}</label>
                            <input id="attach-id" name="article_id" type="number" min="1" inputmode="numeric" class="form-control nf-num nf-answer-input @error('article_id', 'attach') is-invalid @enderror" placeholder="{{ __('storylines.admin.attach_placeholder') }}" required>
                        </div>
                        <button type="submit" class="btn text-nowrap">{{ __('storylines.admin.attach') }}</button>
                    </form>
                    @error('article_id', 'attach')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    <form method="GET" action="{{ route('admin.storylines.edit', $storyline) }}" class="mt-3" role="search">
                        <label class="form-label" for="find">{{ __('storylines.admin.find') }}</label>
                        <div class="input-group">
                            <input id="find" name="q" type="search" class="form-control" value="{{ $q }}" placeholder="{{ __('storylines.admin.find_placeholder') }}">
                            <button type="submit" class="btn">{{ __('storylines.admin.search') }}</button>
                        </div>
                    </form>
                    @if ($q !== '')
                        @if ($found === [])
                            <p class="text-secondary small mt-2 mb-0">{{ __('storylines.admin.found_none') }}</p>
                        @else
                            <ul class="list-unstyled mt-2 mb-0">
                                @foreach ($found as $story)
                                    <li class="d-flex align-items-center gap-2 py-1">
                                        <form method="POST" action="{{ route('admin.storylines.attach', $storyline) }}">
                                            @csrf
                                            <input type="hidden" name="article_id" value="{{ $story->id }}">
                                            <button type="submit" class="btn btn-sm btn-icon" aria-label="{{ __('storylines.admin.attach_story', ['headline' => $story->headline]) }}" title="{{ __('storylines.admin.attach') }}"><x-icon name="plus" :size="16" /></button>
                                        </form>
                                        <span class="text-secondary small nf-num">{{ $story->publishedAt->timezone($tz)->translatedFormat('j M') }}</span>
                                        <span>{{ $story->headline }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endif
                </div>
                @if ($stories === [])
                    <div class="card-body"><x-empty-state icon="timeline">{{ __('storylines.admin.no_stories') }}</x-empty-state></div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($stories as $story)
                            <div class="list-group-item d-flex align-items-center gap-3">
                                <span class="text-secondary small nf-num text-nowrap">{{ $story->publishedAt->timezone($tz)->translatedFormat('j M, H:i') }}</span>
                                <a href="{{ $story->url }}" target="_blank" rel="noopener" class="me-auto">{{ $story->headline }}</a>
                                <form method="POST" action="{{ route('admin.storylines.detach', [$storyline, $story->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-ghost-secondary text-nowrap">{{ __('storylines.admin.detach') }}</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if ($hidden > 0)
                    <div class="card-footer text-secondary small">{{ trans_choice('storylines.admin.hidden', $hidden, ['count' => $hidden]) }}</div>
                @endif
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="card mb-3" aria-labelledby="storyline-fields">
                <div class="card-header"><h2 class="card-title" id="storyline-fields">{{ __('storylines.admin.details') }}</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.storylines.update', $storyline) }}" novalidate>
                        @csrf
                        @method('PUT')
                        @include('storylines.fields', ['prefix' => 'edit', 'locales' => app(\App\Modules\Platform\Contracts\Editions::class)->enabled(), 'default' => $storyline->locale])
                        <button type="submit" class="btn btn-primary">{{ __('storylines.admin.save') }}</button>
                    </form>
                </div>
            </section>
            <p class="d-flex align-items-center gap-2 text-secondary">
                <x-delete-button :action="route('admin.storylines.destroy', $storyline)" :name="$storyline->title" :question="__('storylines.admin.delete_confirm')" :confirm="__('storylines.admin.delete')" />
                {{ __('storylines.admin.delete') }}
            </p>
        </div>
    </div>
</x-layouts.admin>
