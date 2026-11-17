@php $tz = config('app.timezone'); @endphp
<x-layouts.admin :title="__('ads.admin.title')">
    <x-slot:subtitle>{{ __('ads.admin.intro') }}</x-slot:subtitle>
    <x-slot:actions><a href="{{ route('admin.ads.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('ads.admin.new') }}</a></x-slot:actions>
    <x-flash />
    <div class="card">
        @if ($campaigns->isEmpty())
            <div class="card-body text-secondary">{{ __('ads.admin.empty') }}</div>
        @else
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>{{ __('ads.admin.name') }}</th><th>{{ __('ads.admin.advertiser') }}</th><th>{{ __('ads.admin.slots') }}</th><th>{{ __('ads.admin.dates') }}</th><th class="text-end">{{ __('ads.admin.impressions') }}</th><th class="text-end">{{ __('ads.admin.clicks') }}</th><th>{{ __('ads.admin.state') }}</th></tr></thead>
                    <tbody>
                        @foreach ($campaigns as $campaign)
                            <tr>
                                <td><a href="{{ route('admin.ads.edit', $campaign) }}">{{ $campaign->name }}</a> <span class="badge bg-secondary-lt">{{ __('ads.admin.kinds.'.$campaign->kind) }}</span></td>
                                <td>{{ $campaign->advertiser }}</td>
                                <td>{{ collect($campaign->slots)->map(fn (string $s): string => __('ads.slots.'.$s))->join(', ') }}</td>
                                <td class="text-secondary">{{ $campaign->starts_at?->timezone($tz)->translatedFormat('j M') ?? '—' }} – {{ $campaign->ends_at?->timezone($tz)->translatedFormat('j M Y') ?? '…' }}</td>
                                <td class="text-end nf-num">{{ \Illuminate\Support\Number::format($campaign->impressions) }}</td>
                                <td class="text-end nf-num">{{ \Illuminate\Support\Number::format($campaign->clicks) }}@if ($campaign->impressions > 0) <span class="text-secondary">({{ \Illuminate\Support\Number::format($campaign->clicks * 100 / $campaign->impressions, 2) }}%)</span>@endif</td>
                                <td>@if ($campaign->isRunning())<span class="badge bg-success-lt">{{ __('ads.admin.running') }}</span>@else<span class="badge bg-secondary-lt">{{ __('ads.admin.stopped') }}</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $campaigns->links() }}</div>
</x-layouts.admin>
