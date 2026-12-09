{{--
    newsforge.eu/docs: one page of docs/ with the guide list beside it (App\Website). The list is
    the index's own groups; on small screens it folds into a disclosure above the page.
--}}
<x-layouts.public :title="$page->path === '' ? __('website.docs.title') : $page->title" :description="$page->summary" :canonical="$canonical">
    <x-slot:head>
        @vite('resources/scss/website/docs.scss')
        <link rel="alternate" type="text/markdown" href="{{ $canonical }}.md">
    </x-slot:head>

    <div class="nf-container nf-docs">
        <nav class="nf-docs__nav" aria-labelledby="nf-docs-nav-title">
            <details class="nf-docs__toc" @if ($page->path === '') open @endif>
                <summary id="nf-docs-nav-title">{{ __('website.docs.guides') }}</summary>
                <a class="nf-docs__home" href="{{ $docs->url('') }}" @if ($page->path === '') aria-current="page" @endif>{{ __('website.docs.overview') }}</a>
                @foreach ($navigation as $group)
                    <h2 class="nf-docs__group">{{ $group['title'] }}</h2>
                    <ul>
                        @foreach ($group['links'] as $link)
                            <li><a href="{{ $docs->url($link['path']) }}" @if ($link['path'] === $page->path) aria-current="page" @endif>{{ $link['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endforeach
            </details>
            {{-- Beside the page the list is always open; folded only on small screens. --}}
            <script>if (window.matchMedia('(min-width: 992px)').matches) document.currentScript.previousElementSibling.open = true;</script>
        </nav>

        <article class="nf-docs__page">
            @if ($page->path !== '')
                <nav class="nf-breadcrumbs" aria-label="{{ __('content.public.breadcrumb') }}">
                    <ol>
                        <li><a href="{{ $docs->url('') }}">{{ __('website.docs.title') }}</a></li>
                        <li><span aria-current="page">{{ $page->title }}</span></li>
                    </ol>
                </nav>
            @endif
            <div class="nf-doc">{!! $page->html !!}</div>
            <p class="nf-docs__source">
                <a href="{{ config('newsforge.website.repository') }}/blob/main/docs/{{ $page->path === '' ? 'README' : $page->path }}.md">{{ __('website.docs.source') }}</a>
            </p>
        </article>
    </div>
</x-layouts.public>
