<x-layouts.admin :title="__('taxonomy.sections.categories')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('taxonomy.menu'), __('taxonomy.sections.categories')]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.taxonomy.categories.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('taxonomy.categories.add') }}</a>
    </x-slot:actions>

    @include('taxonomy.partials.nav')
    <x-flash />
    @error('term')<x-alert tone="danger">{{ $message }}</x-alert>@enderror

    <div class="card">
        @if ($tree === [])
            <x-empty-state icon="category" :heading="__('taxonomy.categories.empty_heading')">
                {{ __('taxonomy.categories.empty_text') }}
                <x-slot:action><a href="{{ route('admin.taxonomy.categories.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('taxonomy.categories.add') }}</a></x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('taxonomy.name') }}</th>
                            <th scope="col" class="text-end">{{ __('taxonomy.stories') }}</th>
                            <th scope="col">{{ __('taxonomy.state') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('taxonomy.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tree as ['category' => $category, 'depth' => $depth])
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center" style="padding-inline-start: {{ $depth * 1.5 }}rem">
                                        @if ($depth > 0)<x-icon name="corner-down-right" :size="16" class="text-secondary me-2 flex-shrink-0" />@endif
                                        <div>
                                            <div @class(['fw-medium' => $depth === 0])>{{ $category->name }}</div>
                                            @if ($paths[$category->id] ?? null)<div class="text-secondary small font-monospace">/{{ $paths[$category->id] }}</div>@endif
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end nf-num">{{ $counts[$category->id] ?? 0 }}</td>
                                <td>
                                    @if ($category->is_active)
                                        <x-status-badge tone="success">{{ __('taxonomy.categories.active') }}</x-status-badge>
                                    @else
                                        <x-status-badge>{{ __('taxonomy.categories.hidden') }}</x-status-badge>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.taxonomy.categories.create', ['parent' => $category->id]) }}" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('taxonomy.categories.add_child') }}" aria-label="{{ __('taxonomy.categories.add_child_to', ['name' => $category->name]) }}"><x-icon name="plus" /></a>
                                    <a href="{{ route('admin.taxonomy.categories.edit', $category) }}" class="btn btn-icon btn-ghost-secondary" data-bs-toggle="tooltip" title="{{ __('platform.edit') }}" aria-label="{{ __('platform.edit_named', ['name' => $category->name]) }}"><x-icon name="pencil" /></a>
                                    <x-delete-button :action="route('admin.taxonomy.categories.destroy', $category)" :name="$category->name"
                                        :question="__('taxonomy.categories.confirm_delete', ['name' => $category->name])"
                                        :confirm="__('taxonomy.categories.delete')" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
