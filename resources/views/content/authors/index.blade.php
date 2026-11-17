<x-layouts.admin :title="__('content.authors.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.authors.title')]" /></x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.content.authors.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('content.authors.new') }}</a>
    </x-slot:actions>
    <x-flash />

    <div class="card">
        <div class="card-body border-bottom">
            <x-filter-bar class="mb-0">
                <div class="col-sm-5">
                    <label class="form-label" for="q">{{ __('taxonomy.search') }}</label>
                    <input id="q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('content.authors.search_placeholder') }}">
                </div>
            </x-filter-bar>
        </div>
        @if ($authors->isEmpty())
            @if ($search !== '')
                <x-empty-state filtered />
            @else
                <x-empty-state icon="user-edit" :heading="__('content.authors.empty_heading')">
                    {{ __('content.authors.empty_text') }}
                    <x-slot:action><a href="{{ route('admin.content.authors.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('content.authors.new') }}</a></x-slot:action>
                </x-empty-state>
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('content.authors.name') }}</th>
                            <th scope="col">{{ __('content.authors.user') }}</th>
                            <th scope="col" class="text-end">{{ __('content.authors.stories') }}</th>
                            <th scope="col">{{ __('taxonomy.state') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('taxonomy.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($authors as $author)
                            <tr>
                                <td><div class="fw-medium">{{ $author->name }}</div><div class="small text-secondary">{{ $author->job_title }}</div></td>
                                <td>{{ $author->user?->name ?? '—' }}</td>
                                <td class="text-end nf-num">{{ $author->articles_count }}</td>
                                <td>@if ($author->is_active)<x-status-badge tone="success">{{ __('content.authors.active') }}</x-status-badge>@else<x-status-badge>{{ __('taxonomy.categories.hidden') }}</x-status-badge>@endif</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.content.authors.edit', $author) }}" class="btn btn-icon btn-ghost-secondary" aria-label="{{ __('platform.edit_named', ['name' => $author->name]) }}" data-bs-toggle="tooltip" title="{{ __('platform.edit') }}"><x-icon name="pencil" /></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-list-footer :items="$authors" />
        @endif
    </div>
</x-layouts.admin>
