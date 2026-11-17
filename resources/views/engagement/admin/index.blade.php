@php $tz = config('app.timezone'); @endphp
<x-layouts.admin :title="__('engagement.admin.title')">
    <x-slot:actions><a href="{{ route('admin.polls.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('engagement.admin.new') }}</a></x-slot:actions>
    <x-flash />
    <div class="card">
        @if ($polls->isEmpty())
            <div class="card-body text-secondary">{{ __('engagement.admin.empty') }}</div>
        @else
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>{{ __('engagement.admin.question') }}</th><th class="text-end">{{ __('engagement.admin.votes') }}</th><th>{{ __('engagement.admin.state') }}</th><th>{{ __('engagement.admin.created') }}</th></tr></thead>
                    <tbody>
                        @foreach ($polls as $poll)
                            <tr>
                                <td><a href="{{ route('admin.polls.edit', $poll) }}">{{ $poll->question }}</a></td>
                                <td class="text-end nf-num">{{ $poll->options->sum('votes') }}</td>
                                <td>@if ($poll->isOpen())<span class="badge bg-success-lt">{{ __('engagement.admin.open') }}</span>@else<span class="badge bg-secondary-lt">{{ __('engagement.admin.closed_state') }}</span>@endif</td>
                                <td class="text-secondary">{{ $poll->created_at->timezone($tz)->translatedFormat('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $polls->links() }}</div>
</x-layouts.admin>
