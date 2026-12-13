{{-- Dashboard: drafts the person may move on now, with where each stands and since when. --}}
<ul class="nf-dash-list">
    @foreach ($items as $item)
        <li>
            <div class="min-w-0">
                <a href="{{ $item['story']->editUrl }}" class="nf-dash-list__title d-block">{{ $item['story']->headline }}</a>
                <span class="nf-dash-list__meta d-flex flex-wrap align-items-center gap-2 mt-1">
                    <x-stage-badge :kind="$item['kind']">{{ $item['stage'] }}</x-stage-badge>
                    @if ($item['desk'])<span>{{ $item['desk'] }}</span>@endif
                    @if ($item['assigned'])<span>· {{ __('editorial.dashboard.assigned_to_you') }}</span>@endif
                </span>
            </div>
            <time class="nf-dash-list__meta text-end" datetime="{{ $item['since']?->toIso8601String() }}">{{ $item['since']?->diffForHumans(short: true) }}</time>
        </li>
    @endforeach
</ul>
