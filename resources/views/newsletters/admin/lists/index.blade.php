<x-layouts.admin :title="__('newsletters.admin.lists')">
    <x-slot:subtitle>{{ __('newsletters.admin.lists_intro') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('admin.newsletters.lists.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('newsletters.admin.new_list') }}</a></x-slot:actions>
    <x-flash />
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('newsletters.admin.name') }}</th><th>{{ __('newsletters.admin.edition') }}</th><th>{{ __('newsletters.admin.kind') }}</th><th class="text-end">{{ __('newsletters.admin.confirmed') }}</th><th class="text-end">{{ __('newsletters.admin.pending') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($lists as $list)
                        <tr>
                            <td><a href="{{ route('admin.newsletters.lists.edit', $list) }}" class="fw-medium">{{ $list->name }}</a>@unless ($list->is_public) <span class="badge bg-secondary-lt ms-1">{{ __('newsletters.admin.hidden') }}</span>@endunless @if ($list->cadence)<div class="small text-secondary">{{ $list->cadence }}</div>@endif</td>
                            <td>{{ strtoupper($list->locale) }}</td>
                            <td>{{ __('newsletters.admin.kinds.'.$list->kind) }}</td>
                            <td class="text-end nf-num">{{ $counts[$list->id][$confirmed] ?? 0 }}</td>
                            <td class="text-end nf-num">{{ $counts[$list->id][$pending] ?? 0 }}</td>
                            <td class="text-end"><a href="{{ route('admin.newsletters.subscribers.index', $list) }}">{{ __('newsletters.admin.subscribers') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary">{{ __('newsletters.admin.no_lists') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
