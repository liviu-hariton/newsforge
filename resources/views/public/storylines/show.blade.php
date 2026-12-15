@php($tz = config('app.timezone'))
<x-layouts.public :title="$storyline->title" :description="\Illuminate\Support\Str::limit((string) $storyline->summary, 160) ?: __('storylines.public.description', ['title' => $storyline->title])" :canonical="$storyline->url()" :json-ld="$jsonLd">
    <div class="nf-container nf-storyline">
        <header class="nf-storyline__head">
            <p class="nf-storyline__kicker">
                <a href="{{ url(\App\Modules\Storylines\Models\Storyline::word($storyline->locale)) }}">{{ __('storylines.public.title') }}</a>
                @if ($storyline->status === 'active') · <span class="nf-storyline__live">{{ __('storylines.public.developing') }}</span>@endif
            </p>
            <h1 class="nf-storyline__title">{{ $storyline->title }}</h1>
            <p class="nf-storyline__meta">
                {{ trans_choice('storylines.public.count', $count, ['count' => $count]) }} ·
                {{ __('storylines.public.updated') }} <time datetime="{{ $updated->toAtomString() }}">{{ $updated->timezone($tz)->translatedFormat('j F Y, H:i') }}</time>
            </p>
        </header>

        @if ($storyline->paragraphs() !== [])
            <section class="nf-storyline__known" aria-labelledby="known-heading">
                <h2 id="known-heading">{{ __('storylines.public.known') }}</h2>
                @foreach ($storyline->paragraphs() as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </section>
        @endif

        <section aria-labelledby="timeline-heading">
            <h2 class="visually-hidden" id="timeline-heading">{{ __('storylines.public.timeline') }}</h2>
            <ol class="nf-chrono">
                @foreach ($days as $day => $stories)
                    <li class="nf-chrono__day">
                        <h3 class="nf-chrono__date"><time datetime="{{ $day }}">{{ \Carbon\CarbonImmutable::parse($day, $tz)->translatedFormat('l, j F Y') }}</time></h3>
                        <ol class="nf-chrono__stories">
                            @foreach ($stories as $story)
                                <li class="nf-chrono__entry">
                                    <time class="nf-chrono__time" datetime="{{ $story->publishedAt->toAtomString() }}">{{ $story->publishedAt->timezone($tz)->format('H:i') }}</time>
                                    <div>
                                        <h4 class="nf-chrono__headline"><a href="{{ $story->url }}">{{ $story->headline }}</a>@if ($story->isLive) <span class="nf-label nf-label--live">{{ __('live.public.live') }}</span>@endif</h4>
                                        @if ($story->standfirst)<p class="nf-chrono__standfirst">{{ $story->standfirst }}</p>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.public>
