@php($tz = config('app.timezone'))
<x-layouts.admin :title="__('newsletters.admin.issues')">
    <x-slot:subtitle>{{ __('newsletters.admin.issues_intro') }}</x-slot:subtitle>
    <x-slot:actions>
        @can('newsletters.manage')<a href="{{ route('admin.newsletters.lists.index') }}" class="btn">{{ __('newsletters.admin.lists') }}</a>@endcan
        @if ($lists->isNotEmpty())
            <form method="GET" action="{{ route('admin.newsletters.issues.create') }}" class="d-flex gap-2">
                <label class="visually-hidden" for="new-issue-list">{{ __('newsletters.admin.for_list') }}</label>
                <select id="new-issue-list" name="list" class="form-select">@foreach ($lists as $list)<option value="{{ $list->id }}">{{ $list->name }} ({{ strtoupper($list->locale) }})</option>@endforeach</select>
                <button type="submit" class="btn btn-primary text-nowrap"><x-icon name="plus" class="me-1" />{{ __('newsletters.admin.new_issue') }}</button>
            </form>
        @endif
    </x-slot:actions>
    <x-flash />
    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th>{{ __('newsletters.admin.subject') }}</th><th>{{ __('newsletters.admin.newsletter') }}</th><th>{{ __('newsletters.admin.state') }}</th><th>{{ __('newsletters.admin.when') }}</th><th class="text-end">{{ __('newsletters.admin.delivered') }}</th></tr></thead>
                <tbody>
                    @forelse ($issues as $issue)
                        <tr>
                            <td><a href="{{ route('admin.newsletters.issues.edit', $issue) }}" class="fw-medium">{{ $issue->subject }}</a>@if ($issue->is_digest) <span class="badge bg-secondary-lt ms-1">{{ __('newsletters.admin.kinds.digest') }}</span>@endif</td>
                            <td>{{ $issue->list->name }}</td>
                            <td>{{ __('newsletters.admin.issue_statuses.'.$issue->status) }}</td>
                            <td class="nf-num">{{ ($issue->sent_at ?? $issue->scheduled_at)?->timezone($tz)->translatedFormat('j M Y, H:i') ?? '—' }}</td>
                            <td class="text-end nf-num">@if ($issue->status === 'sent' || $issue->status === 'sending'){{ $issue->delivered }} / {{ $issue->recipients }}@if ($issue->failed) <span class="text-danger">· {{ trans_choice('newsletters.admin.failed_count', $issue->failed, ['count' => $issue->failed]) }}</span>@endif @else — @endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary">{{ $lists->isEmpty() ? __('newsletters.admin.no_lists') : __('newsletters.admin.no_issues') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $issues->links() }}</div>
</x-layouts.admin>
