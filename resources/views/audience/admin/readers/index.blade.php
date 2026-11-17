<x-layouts.admin :title="__('audience.admin.title')">
    <x-slot:subtitle>{{ trans_choice('audience.admin.count', $total, ['count' => $total]) }}</x-slot:subtitle>
    @can('readers.manage')
        <x-slot:actions><a href="{{ route('admin.readers.groups.index') }}" class="btn"><x-icon name="users" class="me-1" />{{ __('audience.admin.groups') }}</a></x-slot:actions>
    @endcan
    <x-flash />
    <form method="GET" class="d-flex flex-wrap gap-2 mb-3" role="search">
        <label class="visually-hidden" for="readers-q">{{ __('audience.admin.search') }}</label>
        <input id="readers-q" type="search" name="q" value="{{ $search }}" class="form-control" style="max-width: 22rem" placeholder="{{ __('audience.admin.search_placeholder') }}">
        <label class="visually-hidden" for="readers-status">{{ __('audience.admin.status') }}</label>
        <select id="readers-status" name="status" class="form-select" style="max-width: 14rem">
            <option value="">{{ __('audience.admin.all') }}</option>
            <option value="unverified" @selected($status === 'unverified')>{{ __('audience.admin.unverified') }}</option>
            <option value="closed" @selected($status === 'closed')>{{ __('audience.admin.closed_filter') }}</option>
        </select>
        <button type="submit" class="btn">{{ __('audience.admin.search') }}</button>
    </form>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('audience.fields.email') }}</th><th>{{ __('audience.fields.name') }}</th><th>{{ __('audience.admin.joined') }}</th><th>{{ __('audience.admin.last_sign_in') }}</th></tr></thead>
                <tbody>
                    @forelse ($readers as $reader)
                        <tr>
                            <td>
                                <a href="{{ route('admin.readers.show', $reader) }}" class="fw-medium">{{ $reader->email }}</a>
                                @if ($reader->banned_at)<span class="badge bg-danger-lt ms-1">{{ __('audience.admin.closed_badge') }}</span>@elseif (! $reader->email_verified_at)<span class="badge bg-warning-lt ms-1">{{ __('audience.admin.unverified_badge') }}</span>@endif
                            </td>
                            <td>{{ $reader->name }}</td>
                            <td class="nf-num">{{ $reader->created_at->timezone(config('app.timezone'))->translatedFormat('j M Y') }}</td>
                            <td class="nf-num">{{ $reader->last_login_at?->timezone(config('app.timezone'))->translatedFormat('j M Y, H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-secondary">{{ $search !== '' || $status !== '' ? __('audience.admin.no_results') : __('audience.admin.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $readers->links() }}</div>
</x-layouts.admin>
