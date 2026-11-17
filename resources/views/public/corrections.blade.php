@php($tz = config('app.timezone'))
<x-layouts.public :title="__('content.corrections_page.title')" :description="__('content.corrections_page.intro')" :canonical="$canonical" :alternates="$alternates">
    <div class="nf-container nf-listing nf-corrections">
        <h1 class="nf-listing__title">{{ __('content.corrections_page.title') }}</h1>
        <p class="nf-corrections__intro">
            {{ __('content.corrections_page.intro') }}
            @if ($policy) <a href="{{ $policy['url'] }}">{{ __('content.corrections_page.policy') }}</a>.@endif
            @if ($contact) <a href="{{ $contact['url'] }}">{{ __('content.corrections_page.write') }}</a>@endif
        </p>

        @if ($updates->isEmpty())
            <p class="nf-corrections__empty">{{ __('content.corrections_page.empty') }}</p>
        @else
            <ol class="nf-corrections__list">
                @foreach ($updates as $update)
                    <li class="nf-correction">
                        <time class="nf-correction__date" datetime="{{ $update->published_at->toIso8601String() }}">{{ $update->published_at->timezone($tz)->format('d.m.Y') }}</time>
                        <div>
                            @if ($links[$update->id] ?? null)
                                <a class="nf-correction__story" href="{{ $links[$update->id] }}">{{ $update->article?->headline }}</a>
                            @else
                                <span class="nf-correction__story">{{ $update->article?->headline }}</span>
                            @endif
                            <p class="nf-correction__note"><span class="nf-correction__kind">{{ $update->kind->label() }}:</span> {{ $update->note }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            @include('public.partials.pager', ['page' => $updates->currentPage(), 'pages' => $updates->lastPage(), 'base' => $base])
        @endif
    </div>
</x-layouts.public>
