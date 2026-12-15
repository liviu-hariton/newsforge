@php($tz = config('app.timezone'))
<x-layouts.public :title="__('storylines.public.title')" :description="__('storylines.public.intro')" :canonical="$url" :json-ld="$jsonLd">
    <div class="nf-container nf-listing">
        <h1 class="nf-listing__title">{{ __('storylines.public.title') }}</h1>
        <p class="nf-listing__intro nf-questions__intro">{{ __('storylines.public.intro') }}</p>
        @if ($items === [])
            <p>{{ __('storylines.public.none') }}</p>
        @else
            <ul class="nf-storylines">
                @foreach ($items as $item)
                    <li>
                        <p class="nf-storylines__meta">
                            @if ($item['storyline']->status === 'active')<span class="nf-storyline__live">{{ __('storylines.public.developing') }}</span> · @endif
                            {{ trans_choice('storylines.public.count', $item['count'], ['count' => $item['count']]) }} ·
                            {{ __('storylines.public.latest') }} <time datetime="{{ $item['latest']->publishedAt->toAtomString() }}">{{ $item['latest']->publishedAt->timezone($tz)->translatedFormat('j F, H:i') }}</time>
                        </p>
                        <h2 class="nf-storylines__title"><a href="{{ $item['storyline']->url() }}">{{ $item['storyline']->title }}</a></h2>
                        <p class="nf-storylines__latest">{{ $item['latest']->headline }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.public>
