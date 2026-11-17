@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('tips.inbox.title')">
    <x-slot:subtitle>{{ __('tips.inbox.intro', ['days' => $retention]) }}</x-slot:subtitle>
    @can('tips.manage')
        <x-slot:actions>
            <a href="{{ route('admin.tips.settings') }}" class="btn"><x-icon name="adjustments" class="me-1" />{{ __('tips.inbox.settings') }}</a>
        </x-slot:actions>
    @endcan
    <x-flash />
    <nav class="nav nav-underline mb-3" aria-label="{{ __('tips.inbox.filter') }}">
        <a href="{{ route('admin.tips.index') }}" @class(['nav-link', 'active' => $status === ''])>{{ __('tips.inbox.all') }}</a>
        @foreach (App\Modules\Tips\Models\Tip::STATUSES as $option)
            <a href="{{ route('admin.tips.index', ['status' => $option]) }}" @class(['nav-link', 'active' => $status === $option])>{{ __('tips.statuses.'.$option) }}</a>
        @endforeach
    </nav>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('tips.inbox.received') }}</th><th>{{ __('tips.inbox.message') }}</th><th>{{ __('tips.inbox.status') }}</th><th class="text-end">{{ __('tips.inbox.files') }}</th></tr></thead>
                <tbody>
                    @forelse ($tips as $tip)
                        <tr>
                            <td class="nf-num text-nowrap">{{ $tip->created_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</td>
                            <td><a href="{{ route('admin.tips.show', $tip) }}" @class(['fw-semibold' => $tip->status === 'new'])>{{ \Illuminate\Support\Str::limit($tip->message, 90) }}</a></td>
                            <td>{{ __('tips.statuses.'.$tip->status) }}</td>
                            <td class="text-end nf-num">{{ $tip->files_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-secondary">{{ __('tips.inbox.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $tips->links() }}</div>
</x-layouts.admin>
