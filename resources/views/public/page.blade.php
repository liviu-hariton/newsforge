<x-layouts.public :title="$seoTitle ?? $title" :description="$seoDescription" :canonical="$canonical" :alternates="$translations" :json-ld="$jsonLd ?? []">
    <article class="nf-container nf-article nf-page">
        <div class="nf-article__column">
            <h1 class="nf-headline nf-article__headline">{{ $title }}</h1>
            <div class="nf-article__body">{!! $body !!}</div>
        </div>
    </article>
</x-layouts.public>
