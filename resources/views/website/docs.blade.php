{{--
    newsforge.eu/docs: one page of docs/ with the guide list beside it and, on wide screens, its
    sections on the other side (App\Website; mockups/Site › Docs layout). The list is the index's
    own groups; on small screens it folds into a disclosure above the page.
--}}
<x-layouts.public :title="$page->path === '' ? __('website.docs.title') : $page->title" :description="$page->summary" :canonical="$canonical">
    <x-slot:head>
        @vite('resources/scss/website/docs.scss')
        <link rel="alternate" type="text/markdown" href="{{ $canonical }}.md">
    </x-slot:head>

    @php($source = config('newsforge.website.repository').'/blob/main/docs/'.($page->path === '' ? 'README' : $page->path).'.md')

    <div @class(['nf-container', 'nf-docs', 'nf-docs--toc' => count($page->headings) > 1])>
        <nav class="nf-docs__nav" aria-labelledby="nf-docs-nav-title" data-nf-docs-nav>
            <details class="nf-docs__toc" @if ($page->path === '') open @endif>
                <summary id="nf-docs-nav-title">{{ __('website.docs.guides') }}</summary>
                <ul>
                    <li><a href="{{ $docs->url('') }}" @if ($page->path === '') aria-current="page" @endif>{{ __('website.docs.overview') }}</a></li>
                </ul>
                @foreach ($navigation as $group)
                    <h2 class="nf-docs__group">{{ $group['title'] }}</h2>
                    <ul>
                        @foreach ($group['links'] as $link)
                            <li><a href="{{ $docs->url($link['path']) }}" @if ($link['path'] === $page->path) aria-current="page" @endif>{{ $link['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endforeach
            </details>
            {{-- Beside the page the list is always open, with the current guide in view; folded only on small screens. --}}
            <script>
                (function (nav) {
                    if (!window.matchMedia('(min-width: 992px)').matches) return;
                    nav.querySelector('details').open = true;
                    var current = nav.querySelector('[aria-current="page"]');
                    if (current && current.offsetTop > nav.clientHeight * 0.6) nav.scrollTop = current.offsetTop - nav.clientHeight / 3;
                })(document.currentScript.parentElement);
            </script>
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
            <p class="nf-docs__source"><a href="{{ $source }}">{{ __('website.docs.source') }}</a></p>
        </article>

        @if (count($page->headings) > 1)
            <nav class="nf-docs__sections" aria-labelledby="nf-docs-sections-title" data-nf-docs-sections>
                <h2 class="nf-docs__sections-title" id="nf-docs-sections-title">{{ __('website.docs.on_this_page') }}</h2>
                <ul>
                    @foreach ($page->headings as $heading)
                        <li><a href="#{{ $heading['id'] }}">{{ $heading['title'] }}</a></li>
                    @endforeach
                </ul>
                <a class="nf-docs__sections-source" href="{{ $source }}">{{ __('website.docs.source') }}</a>
            </nav>
        @endif
    </div>

    {{-- Copy buttons on code blocks, and the section being read marked in "On this page". Without JavaScript neither shows. --}}
    <script>
        (function () {
            var copied = @json(__('website.docs.copied')), copy = @json(__('website.docs.copy'));
            document.querySelectorAll('.nf-code__copy').forEach(function (button) {
                if (!navigator.clipboard) return;
                button.hidden = false;
                button.setAttribute('aria-live', 'polite');
                button.addEventListener('click', function () {
                    var code = button.closest('.nf-code').querySelector('pre').innerText.replace(/\n$/, '');
                    navigator.clipboard.writeText(code).then(function () {
                        button.textContent = copied;
                        setTimeout(function () { button.textContent = copy; }, 2000);
                    });
                });
            });

            var list = document.querySelector('[data-nf-docs-sections]');
            if (!list || !('IntersectionObserver' in window)) return;
            var links = {}, current = null;
            list.querySelectorAll('a[href^="#"]').forEach(function (a) { links[a.getAttribute('href').slice(1)] = a; });
            var mark = function (id) {
                if (current) current.removeAttribute('aria-current');
                current = links[id] || null;
                if (current) current.setAttribute('aria-current', 'location');
            };
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) { if (entry.isIntersecting) mark(entry.target.id); });
            }, { rootMargin: '0px 0px -70% 0px' });
            Object.keys(links).forEach(function (id) { var h = document.getElementById(id); if (h) observer.observe(h); });
        })();
    </script>
</x-layouts.public>
