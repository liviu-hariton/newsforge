@php($timezone = config('app.timezone'))
<x-layouts.admin :title="__('content.takedown.archive')">
    <x-slot:subtitle>{{ __('content.takedown.archive_intro') }}</x-slot:subtitle>
    <x-flash />

    <section class="card" aria-label="{{ __('content.takedown.archive') }}">
        @if ($takedowns->isEmpty())
            <div class="card-body"><x-empty-state icon="archive">{{ __('content.takedown.none') }}</x-empty-state></div>
        @else
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead>
                        <tr>
                            <th>{{ __('content.takedown.story') }}</th>
                            <th>{{ __('content.takedown.reason') }}</th>
                            <th>{{ __('content.takedown.when') }}</th>
                            <th>{{ __('content.takedown.by') }}</th>
                            <th>{{ __('content.takedown.state') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($takedowns as $takedown)
                            <tr>
                                <td><a href="{{ route('admin.content.legal.show', $takedown) }}" class="fw-medium">{{ $takedown->snapshot['headline'] ?? '#'.$takedown->article_id }}</a>@if ($takedown->reference)<div class="text-secondary small">{{ $takedown->reference }}</div>@endif</td>
                                <td>{{ $takedown->reason->label() }}</td>
                                <td class="text-secondary text-nowrap nf-num">{{ $takedown->created_at->timezone($timezone)->translatedFormat('j M Y, H:i') }}</td>
                                <td class="text-secondary">{{ $takedown->taker?->name ?? '—' }}</td>
                                <td>
                                    @if ($takedown->isActive())
                                        <x-status-badge tone="danger">{{ __('content.takedown.active') }}</x-status-badge>
                                    @else
                                        <x-status-badge tone="neutral">{{ __('content.takedown.lifted_badge') }}</x-status-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($takedowns->hasPages())<div class="card-footer">{{ $takedowns->links() }}</div>@endif
        @endif
    </section>
</x-layouts.admin>
