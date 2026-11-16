<x-layouts.admin :title="__('media.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('media.menu')]" />
    </x-slot:breadcrumbs>

    <x-flash />
    @error('media')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <section class="card mb-3" aria-labelledby="media-upload">
        <div class="card-header"><h2 class="card-title" id="media-upload">{{ __('media.upload') }}</h2></div>
        <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="card-body" novalidate>
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-lg-6">
                    <x-form.field name="files[]" type="file" :label="__('media.files')" accept="image/jpeg,image/png,image/webp,image/avif,image/gif" multiple required :help="__('media.upload_help')" />
                </div>
                <div class="col-lg-4">
                    <x-form.switch name="is_private" :label="__('media.private')" :help="__('media.private_help')" />
                </div>
                <div class="col-lg-2 text-lg-end mb-3">
                    <button type="submit" class="btn btn-primary"><x-icon name="upload" class="me-1" />{{ __('media.upload') }}</button>
                </div>
            </div>
            @error('files.*')<div class="text-danger small">{{ $message }}</div>@enderror
        </form>
    </section>

    <div class="card">
        <div class="card-body border-bottom">
            <x-filter-bar class="mb-0">
                <div class="col-sm-5">
                    <label class="form-label" for="q">{{ __('media.search') }}</label>
                    <input id="q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('media.search_placeholder') }}">
                </div>
                <div class="col-sm-auto">
                    <label class="form-label" for="filter">{{ __('media.filter') }}</label>
                    <select id="filter" name="filter" class="form-select">
                        @foreach (__('media.filters') as $key => $label)
                            <option value="{{ $key === 'all' ? '' : $key }}" @selected($filter === $key || ($key === 'all' && $filter === ''))>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </x-filter-bar>
        </div>

        @if ($items->isEmpty())
            @if ($search !== '' || $filter !== '')
                <x-empty-state filtered />
            @else
                <x-empty-state icon="photo" :heading="__('media.empty_heading')">{{ __('media.empty_text') }}</x-empty-state>
            @endif
        @else
            <div class="card-body">
                <ul class="list-unstyled row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-xl-6 g-3 mb-0">
                    @foreach ($items as $item)
                        <li class="col">
                            <a href="{{ route('admin.media.edit', $item) }}" class="nf-media-tile">
                                <img src="{{ route('admin.media.preview', [$item, 'thumb']) }}" width="240" height="240" alt="" loading="lazy">
                                <span class="nf-media-tile__title">{{ $item->title }}</span>
                                @if ($item->credit)<span class="nf-media-tile__credit">{{ $item->credit }}</span>@endif
                                <span class="d-flex flex-wrap gap-1 mt-1">
                                    @if ($item->is_private)<x-status-badge tone="warning" icon="lock">{{ __('media.private') }}</x-status-badge>@endif
                                    @if ($item->licenceExpired())<x-status-badge tone="danger">{{ __('media.expired') }}</x-status-badge>@endif
                                    @if ($item->is_ai_generated)<span class="nf-label nf-label--ai">{{ __('media.ai') }}</span>@endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <x-list-footer :items="$items" />
        @endif
    </div>
</x-layouts.admin>
