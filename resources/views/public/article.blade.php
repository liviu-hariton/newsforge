@php
    use App\Modules\Content\Data\Genre;
    $tz = config('app.timezone');
    $genre = $article->genre;
    $sponsor = $genre === Genre::Sponsored ? ($article->genre_data['sponsor_name'] ?? null) : null;
    $description = $article->seo_description ?? $article->standfirst;
    $updates = $article->updates;
@endphp
<x-layouts.public :title="$article->seo_title ?? $article->headline" :description="$description" :canonical="$canonical" :alternates="$translations"
    type="article" :image="$lead?->fallbacks['wide'] ?? null" :json-ld="$jsonLd ?? []">
    <article @class(['nf-container', 'nf-article', 'nf-genre-'.$genre->value])>
        <div class="nf-article__column">
            @include('public.partials.breadcrumbs', ['trail' => $trail])

            <header class="nf-article__header">
                <div class="nf-article__labels">
                    @if ($live)<span @class(['nf-label', 'nf-label--live' => $live->isLive, 'nf-label--ended' => ! $live->isLive])>{{ $live->isLive ? __('live.public.live') : __('live.public.ended') }}</span>@endif
                    @if ($genre->isLabelled())<span @class(['nf-label', 'nf-label--'.$genre->labelStyle() => $genre->labelStyle()])>{{ $genre->label() }}</span>@endif
                    @if ($article->is_premium)<span class="nf-label nf-label--premium">{{ __('content.public.premium_label') }}</span>@endif
                </div>
                <h1 class="nf-headline nf-article__headline">{{ $article->headline }}</h1>
                @if ($article->standfirst)<p class="nf-article__standfirst">{{ $article->standfirst }}</p>@endif
                @if ($article->key_points)
                    <section class="nf-keypoints" aria-labelledby="keypoints-title">
                        <h2 class="nf-keypoints__title" id="keypoints-title">{{ __('content.public.key_points') }}</h2>
                        <ul class="nf-keypoints__list">
                            @foreach ($article->key_points as $point)<li>{{ $point }}</li>@endforeach
                        </ul>
                    </section>
                @endif
                @if ($sponsor)<p class="nf-box--sponsored nf-article__sponsor">{{ __('content.public.sponsored_by', ['sponsor' => $sponsor]) }}</p>@endif

                <div class="nf-byline">
                    @if ($authors !== [])
                        <ul class="nf-byline__avatars" aria-hidden="true">
                            @foreach ($authors as $entry)
                                <li>@if ($entry['photo'])<x-media.picture :media="$entry['photo']" ratio="square" sizes="40px" alt="" />@else<span class="nf-byline__initials">{{ mb_substr($entry['author']->name, 0, 1) }}</span>@endif</li>
                            @endforeach
                        </ul>
                        <p class="nf-byline__names">{{ __('content.public.by') }}
                            @foreach ($authors as $entry)
                                @if (! $loop->first){{ $loop->last ? ' '.__('content.public.and').' ' : ', ' }}@endif<a href="{{ $entry['url'] }}" rel="author">{{ $entry['author']->name }}</a>
                            @endforeach
                        </p>
                    @endif
                    <p class="nf-byline__dates">
                        {{ __('content.public.published') }} <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->timezone($tz)->locale($locale)->translatedFormat('j M Y, H:i') }}</time>
                        @if ($article->content_updated_at)· {{ __('content.public.updated') }} <time datetime="{{ $article->content_updated_at->toIso8601String() }}">{{ $article->content_updated_at->timezone($tz)->locale($locale)->translatedFormat('j M, H:i') }}</time>@endif
                        · {{ trans_choice('content.public.read_time', $article->read_minutes, ['count' => $article->read_minutes]) }}
                    </p>
                </div>
                <div class="nf-article__actions"><x-save-button :article-id="$article->id" /></div>
                @include('public.listen', ['audio' => $audio ?? null])
            </header>

            @if ($lead)
                <figure class="nf-figure nf-article__lead">
                    <x-media.picture :media="$lead" ratio="wide" sizes="(min-width: 992px) 680px, 100vw" priority />
                    @if ($lead->caption || $lead->credit || $lead->isAiGenerated)
                        <figcaption class="nf-figure__caption">{{ $lead->caption }} @if ($lead->credit)<span class="nf-figure__credit">{{ $lead->credit }}</span>@endif @if ($lead->isAiGenerated)<span class="nf-label nf-label--ai">{{ __('content.public.ai_image') }}</span>@endif</figcaption>
                    @endif
                </figure>
            @endif

            @if ($live)
                @include('live.stream', ['live' => $live, 'article' => $article, 'url' => $canonical, 'tz' => $tz, 'locale' => $locale])
            @endif

            <div @class(['nf-article__body', 'nf-article__body--ends' => $decision->full && ! $live]) @if (! $decision->full) data-nf-paywalled @endif>
                {!! $body !!}
            </div>

            @if ($decision->full)
                @if ($decision->reason === \App\Modules\Membership\Data\AccessDecision::GIFT)<x-gift-received />@endif
                <x-gift-story :article-id="$article->id" :gated="$gated" :url="$canonical" />
                <x-meter-count :decision="$decision" />
                @if ($decision->remaining() === null || $decision->remaining() > 2)<x-prompt-box :category-id="$article->category_id" />@endif
            @else
                <x-paywall :decision="$decision" />
            @endif

            <x-ad slot="article" :category-id="$article->category_id" />

            <x-storyline :article-id="$article->id" />

            <x-ask-question :article-id="$article->id" />

            <x-comments :article-id="$article->id" />

            @if ($updates->isNotEmpty())
                <section class="nf-box--correction nf-article__updates" aria-labelledby="updates-heading">
                    <h2 id="updates-heading" class="nf-article__aside-heading">{{ __('content.public.corrections') }}</h2>
                    @foreach ($updates as $update)
                        <p><strong>{{ $update->kind->label() }} · <time datetime="{{ $update->published_at->toIso8601String() }}">{{ $update->published_at->timezone($tz)->locale($locale)->translatedFormat('j M, H:i') }}</time></strong><br>{{ $update->note }}</p>
                    @endforeach
                    @if ($correctionsUrl ?? null)<a href="{{ $correctionsUrl }}">{{ __('content.public.all_corrections') }}</a>@endif
                </section>
            @endif

            @if ($preferredSources ?? null)
                <p class="nf-article__preferred"><a href="{{ $preferredSources }}" rel="noopener"><x-icon name="star" :size="18" />{{ __('distribution.preferred_sources') }}</a></p>
            @endif

            @if ($tags !== [] || $topics !== [])
                <nav class="nf-article__topics" aria-labelledby="topics-heading">
                    <h2 id="topics-heading" class="nf-article__aside-heading">{{ __('content.public.tags') }}</h2>
                    <ul>
                        @foreach ([...$topics, ...$tags] as $term)
                            @if ($term->url)<li><a href="{{ $term->url }}">{{ $term->name }}</a></li>@endif
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>

        @if ($related !== [])
            <aside class="nf-article__rail" aria-labelledby="related-heading">
                <h2 id="related-heading" class="nf-rail__heading">{{ __('content.public.related') }}</h2>
                @foreach ($related as $story)
                    <x-public.story-card :story="$story" variant="text" :heading-level="3" />
                @endforeach
            </aside>
        @endif
    </article>
</x-layouts.public>
