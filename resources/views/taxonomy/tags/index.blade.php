<x-layouts.admin :title="__('taxonomy.sections.tags')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('taxonomy.menu'), __('taxonomy.sections.tags')]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.taxonomy.tags.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('taxonomy.tags.add') }}</a>
    </x-slot:actions>

    @include('taxonomy.partials.nav')
    <x-flash />

    <div class="card">
        <div class="card-body border-bottom">
            <x-filter-bar class="mb-0">
                <div class="col-sm-5">
                    <label class="form-label" for="q">{{ __('taxonomy.search') }}</label>
                    <input id="q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('taxonomy.tags.search_placeholder') }}">
                </div>
            </x-filter-bar>
        </div>
        @if ($items->isEmpty())
            @if ($search !== '')
                <x-empty-state filtered />
            @else
                <x-empty-state icon="tags" :heading="__('taxonomy.tags.empty_heading')">
                    {{ __('taxonomy.tags.empty_text') }}
                    <x-slot:action><a href="{{ route('admin.taxonomy.tags.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('taxonomy.tags.add') }}</a></x-slot:action>
                </x-empty-state>
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('taxonomy.name') }}</th>
                            <th scope="col" class="text-end">{{ __('taxonomy.stories') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('taxonomy.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $term)
                            <tr>
                                <td>
                                    <div class="fw-medium">{{ $term->name }}</div>
                                    <div class="text-secondary small font-monospace">/{{ $term->slug }}</div>
                                </td>
                                <td class="text-end nf-num">{{ $counts[$term->id] ?? 0 }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.taxonomy.tags.edit', $term) }}" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('platform.edit') }}" aria-label="{{ __('platform.edit_named', ['name' => $term->name]) }}"><x-icon name="pencil" /></a>
                                    <x-delete-button :action="route('admin.taxonomy.tags.destroy', $term)" :name="$term->name"
                                        :question="__('taxonomy.tags.confirm_delete', ['name' => $term->name])"
                                        :confirm="__('taxonomy.tags.delete')" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-list-footer :items="$items" />
        @endif
    </div>
</x-layouts.admin>
