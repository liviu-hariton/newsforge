<x-layouts.public :title="$seoTitle ?? $title" :description="$seoDescription" :canonical="$canonical" :alternates="$translations" :json-ld="$jsonLd ?? []">
    <article class="nf-container nf-article nf-page">
        <div class="nf-article__column">
            <h1 class="nf-headline nf-article__headline">{{ $title }}</h1>
            <div class="nf-article__body">{!! $body !!}</div>

            @if (($ownership ?? null) && ! $ownership->isEmpty())
                @include('trust.public.ownership', ['disclosure' => $ownership, 'identity' => $identity, 'locale' => $locale])
            @endif

            @if (($team ?? []) !== [])
                <ul class="nf-team">
                    @foreach ($team as $member)
                        <li>
                            @if ($member['url'])<a href="{{ $member['url'] }}">{{ $member['name'] }}</a>@else<span>{{ $member['name'] }}</span>@endif
                            @if ($member['role'])<span class="nf-team__role">{{ $member['role'] }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </article>
</x-layouts.public>
