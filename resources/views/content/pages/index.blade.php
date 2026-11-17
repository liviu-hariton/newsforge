<x-layouts.admin :title="__('content.pages.title')">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.pages.title')]" /></x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.content.pages.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('content.pages.new') }}</a>
    </x-slot:actions>
    <x-flash />

    <div class="card">
        @if ($pages->isEmpty())
            <x-empty-state icon="file-text" :heading="__('content.pages.empty_heading')">
                {{ __('content.pages.empty_text') }}
                <x-slot:action><a href="{{ route('admin.content.pages.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('content.pages.new') }}</a></x-slot:action>
            </x-empty-state>
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th scope="col">{{ __('content.pages.page_title') }}</th><th scope="col">{{ __('content.pages.trust_role') }}</th><th scope="col">{{ __('taxonomy.state') }}</th><th scope="col"><span class="visually-hidden">{{ __('taxonomy.actions') }}</span></th></tr></thead>
                    <tbody>
                        @foreach ($pages as $page)
                            <tr>
                                <td><div class="fw-medium">{{ $page->title }}</div>@if ($paths[$page->id] ?? null)<div class="small text-secondary font-monospace">/{{ $paths[$page->id] }}</div>@endif</td>
                                <td>{{ $page->trust_role ? __('content.pages.roles.'.$page->trust_role) : '—' }}</td>
                                <td>@if ($page->is_published)<x-stage-badge kind="published">{{ __('content.pages.published') }}</x-stage-badge>@else<x-stage-badge kind="draft">{{ __('content.pages.draft') }}</x-stage-badge>@endif</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.content.pages.edit', $page) }}" class="btn btn-icon btn-ghost-secondary" aria-label="{{ __('platform.edit_named', ['name' => $page->title]) }}"><x-icon name="pencil" /></a>
                                    <x-delete-button :action="route('admin.content.pages.destroy', $page)" :name="$page->title" :question="__('content.pages.confirm_delete', ['title' => $page->title])" :confirm="__('content.pages.delete')" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-layouts.admin>
