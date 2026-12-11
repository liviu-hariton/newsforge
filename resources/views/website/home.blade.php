{{--
    newsforge.eu's front page (App\Website\Http\WebsiteHome; mockups/ScreenSite). The four verbs
    close on the brand's square full stop. The admin drawings show Gazeta Deltei, the invented
    demo newsroom (SiteCopy::DEMO), and say so. Words: lang/{en,ro}/website.php › home.
--}}
@php
    $demo = \App\Website\Content\SiteCopy::DEMO;
    $h = fn (string $key) => __('website.home.'.$key);
    $features = $prefix.'/'.__('website.home.features');
@endphp
<x-layouts.public :title="$title" :description="$description" :canonical="$canonical" :alternates="$alternates" :json-ld="$jsonLd">
    <x-slot:head>
        @vite('resources/scss/website/home.scss')
    </x-slot:head>

    {{-- First viewport: what it is, in four verbs, and the planning board where a day starts. --}}
    <section class="nf-container nf-home-hero" aria-labelledby="home-title">
        <div class="nf-home-hero__text">
            <h1 class="nf-home-hero__title" id="home-title">
                @foreach ($h('hero.words') as $word)
                    <span class="nf-home-hero__word" style="--nf-i: {{ $loop->index }}">{{ $word }}<span class="nf-dot" aria-hidden="true"></span><span class="visually-hidden">.</span></span>
                @endforeach
            </h1>
            <p class="nf-home-hero__lede">{{ $h('hero.lede') }}</p>
            <div class="nf-home-actions">
                <a class="nf-button nf-button--primary" href="{{ $demoUrl }}">{{ $h('hero.demo') }}<x-icon name="arrow-right" :size="20" /></a>
                <a class="nf-button nf-button--outline" href="{{ $h('hero.install_href') }}">{{ $h('hero.install') }}</a>
            </div>
            <ul class="nf-home-facts">
                @foreach ($h('hero.facts') as $fact)<li>{{ $fact }}</li>@endforeach
            </ul>
        </div>

        <figure class="nf-home-figure nf-home-hero__board">
            <div class="nf-shot" data-bs-theme="dark" aria-hidden="true">
                <div class="nf-shot__bar"><span class="nf-shot__title">{{ $h('board.label') }}</span></div>
                <div class="nf-board" lang="ro">
                    @foreach ($h('board.columns') as $column)
                        <div class="nf-board__column">
                            <span class="nf-board__heading" lang="{{ app()->getLocale() }}">{{ $column }} <span class="nf-board__count">{{ count($demo['board'][$loop->index]) }}</span></span>
                            @foreach ($demo['board'][$loop->index] as $card)
                                <div @class(['nf-board__card', 'nf-board__card--filed' => $loop->parent->last])>
                                    <span class="nf-board__slug">{{ $card['slug'] }}</span>
                                    @if ($card['who'] !== '')
                                        <span class="nf-board__meta"><span class="nf-board__who">{{ $card['who'] }}</span><time>{{ $card['time'] }}</time></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
            <figcaption>{{ $h('board.caption') }}</figcaption>
        </figure>
    </section>

    {{-- The same four verbs, one line each, each with its guide. --}}
    <section class="nf-home-pillars" aria-labelledby="pillars-title">
        <div class="nf-container">
            <h2 class="nf-home-h2" id="pillars-title">{{ $h('pillars.title') }}</h2>
            <ul class="nf-home-pillars__list">
                @foreach ($h('pillars.items') as $pillar)
                    <li class="nf-home-pillar">
                        <h3 class="nf-home-pillar__title">{{ $pillar['title'] }}<span class="nf-dot" aria-hidden="true"></span></h3>
                        <p>{{ $pillar['text'] }}</p>
                        <a href="{{ $pillar['href'] }}">{{ $pillar['link'] }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Three moments of a newsroom's day, each beside a drawing of the screen it happens on. --}}
    <div class="nf-container nf-home-tour">
        <section class="nf-home-feature" aria-labelledby="editor-title">
            <div class="nf-home-feature__text">
                <h2 class="nf-home-h2" id="editor-title">{{ $h('editor.title') }}</h2>
                <p>{{ $h('editor.text') }}</p>
                <ul class="nf-home-points">@foreach ($h('editor.points') as $point)<li>{{ $point }}</li>@endforeach</ul>
                <a class="nf-home-more" href="{{ $h('editor.href') }}">{{ $h('editor.link') }}<x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="nf-home-figure" aria-hidden="true">
                <div class="nf-shot nf-editor" data-bs-theme="dark">
                    <div class="nf-shot__bar"><span class="nf-presence"><span class="nf-presence__avatar">IM</span>{{ $h('editor.ui.editing') }}</span></div>
                    <div class="nf-editor__body">
                        <div class="nf-editor__page" lang="ro">
                            <p class="nf-editor__headline">{{ $demo['story']['headline'] }}</p>
                            <p class="nf-editor__standfirst">{{ $demo['story']['standfirst'] }}</p>
                            <span class="nf-editor__line"></span><span class="nf-editor__line"></span><span class="nf-editor__line nf-editor__line--short"></span>
                            <span class="nf-editor__image"></span>
                            <span class="nf-editor__line"></span><span class="nf-editor__line nf-editor__line--short"></span>
                        </div>
                        <div class="nf-editor__panel">
                            <div class="nf-editor__field"><span class="nf-editor__label">{{ $h('editor.ui.desk') }}</span>{{ $h('editor.ui.desk_name') }}</div>
                            <div class="nf-editor__field">
                                <span class="nf-editor__label">{{ $h('editor.ui.signoff') }}</span>
                                <span class="nf-steps"><span class="is-done"></span><span></span></span>{{ $h('editor.ui.signoff_state') }}
                            </div>
                            <div class="nf-editor__field nf-editor__field--embargo"><x-icon name="nf-embargo" :size="16" />{{ $h('editor.ui.embargo') }} <time>{{ $demo['story']['embargo'] }}</time></div>
                            <div class="nf-editor__ai">
                                <span class="nf-editor__ai-title"><x-icon name="nf-ai" :size="16" />{{ $h('editor.ui.ai') }}</span>
                                <span class="nf-editor__ai-actions"><span>{{ $h('editor.ui.accept') }}</span><span>{{ $h('editor.ui.reject') }}</span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="nf-home-feature nf-home-feature--flip" aria-labelledby="live-title">
            <div class="nf-home-feature__text">
                <h2 class="nf-home-h2" id="live-title">{{ $h('live.title') }}</h2>
                <p>{{ $h('live.text') }}</p>
                <ul class="nf-home-points">@foreach ($h('live.points') as $point)<li>{{ $point }}</li>@endforeach</ul>
                <a class="nf-home-more" href="{{ $h('live.href') }}">{{ $h('live.link') }}<x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="nf-home-figure" aria-hidden="true">
                <div class="nf-shot nf-liveblog">
                    <div class="nf-liveblog__head">
                        <span class="nf-label nf-label--live">{{ $h('live.ui.live') }}</span>
                        <span class="nf-liveblog__count">{{ $h('live.ui.count') }}</span>
                    </div>
                    <p class="nf-liveblog__headline" lang="ro">{{ $demo['live']['headline'] }}</p>
                    <span class="nf-liveblog__pill"><x-icon name="arrow-up" :size="16" />{{ $h('live.ui.new') }}</span>
                    <ol class="nf-liveblog__posts" lang="ro">
                        @foreach ($demo['live']['posts'] as $post)
                            <li><time>{{ $post['time'] }}</time><span>{{ $post['text'] }}</span></li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        <section class="nf-home-feature" aria-labelledby="revenue-title">
            <div class="nf-home-feature__text">
                <h2 class="nf-home-h2" id="revenue-title">{{ $h('revenue.title') }}</h2>
                <p>{{ $h('revenue.text') }}</p>
                <ul class="nf-home-points">@foreach ($h('revenue.points') as $point)<li>{{ $point }}</li>@endforeach</ul>
                <a class="nf-home-more" href="{{ $h('revenue.href') }}">{{ $h('revenue.link') }}<x-icon name="arrow-right" :size="16" /></a>
            </div>
            <div class="nf-home-figure" aria-hidden="true">
                <div class="nf-shot nf-join" lang="ro">
                    <p class="nf-join__pitch">{{ $demo['paywall']['pitch'] }}</p>
                    <span class="nf-join__plans" lang="{{ app()->getLocale() }}"><span class="is-on">{{ $h('revenue.ui.monthly') }}</span><span>{{ $h('revenue.ui.yearly') }}</span></span>
                    <span class="nf-join__button">{{ $demo['paywall']['join'] }}</span>
                    <span class="nf-join__meter">
                        <span class="nf-join__squares">@for ($i = 1; $i <= $demo['paywall']['free']; $i++)<span @class(['is-read' => $i <= $demo['paywall']['read']])></span>@endfor</span>
                        {{ $demo['paywall']['meter'] }}
                    </span>
                </div>
            </div>
        </section>
    </div>

    {{-- The demo: Gazeta Deltei's newspaper and its newsroom, with the shared sign-ins (config newsforge.demo.accounts). --}}
    <section class="nf-home-demo" aria-labelledby="demo-title">
        <div class="nf-container nf-home-demo__inner">
            <figure class="nf-home-figure nf-home-demo__figure">
                <div class="nf-shot nf-paper" aria-hidden="true" lang="ro">
                    <div class="nf-paper__banner"><span class="nf-paper__label">Demo</span>{{ $demo['front']['banner'] }}</div>
                    <div class="nf-paper__masthead">Gazeta Deltei</div>
                    <div class="nf-paper__nav">@foreach ($demo['front']['sections'] as $section)<span>{{ $section }}</span>@endforeach</div>
                    <div class="nf-paper__body">
                        <div class="nf-paper__lead">
                            <span class="nf-paper__image"></span>
                            <p class="nf-paper__headline">{{ $demo['front']['lead'] }}</p>
                        </div>
                        <div class="nf-paper__more">
                            @foreach ($demo['front']['more'] as $headline)
                                <p>{{ $headline }}</p>
                            @endforeach
                        </div>
                    </div>
                </div>
                <figcaption>{{ $h('demo.caption') }}</figcaption>
            </figure>

            <div class="nf-home-demo__text">
                <h2 class="nf-home-h2" id="demo-title">{{ $h('demo.title') }}</h2>
                <p class="nf-home-demo__lede">{{ $h('demo.text') }}</p>
                <ul class="nf-home-doors">
                    @foreach (['paper' => ['reader', $demoUrl], 'newsroom' => ['owner', rtrim($demoUrl, '/').'/admin/login']] as $door => [$account, $href])
                        <li class="nf-home-door">
                            <h3 class="nf-home-door__title">{{ $h('demo.'.$door.'.title') }}</h3>
                            <p>{{ $h('demo.'.$door.'.text') }}</p>
                            <dl class="nf-home-door__account">
                                <div><dt>{{ $h('demo.'.$account) }}</dt><dd><code>{{ $demoAccounts[$account] }}</code></dd></div>
                                <div><dt>{{ $h('demo.password') }}</dt><dd><code>{{ $demoAccounts['password'] }}</code></dd></div>
                            </dl>
                            <a @class(['nf-button', 'nf-button--primary' => $loop->first, 'nf-button--outline' => ! $loop->first]) href="{{ $href }}">{{ $h('demo.'.$door.'.link') }}<x-icon name="arrow-right" :size="20" /></a>
                        </li>
                    @endforeach
                </ul>
                <p class="nf-home-demo__note">{{ $h('demo.one_click') }}</p>
            </div>
        </div>
    </section>

    {{-- Who it is for: the newsroom on paper, the developer on the dark side. --}}
    <section class="nf-home-audiences" aria-label="{{ $h('newsrooms.title') }} · {{ $h('developers.title') }}">
        <div class="nf-home-audience">
            <h2 class="nf-home-h2">{{ $h('newsrooms.title') }}</h2>
            <p>{{ $h('newsrooms.text') }}</p>
            <ul class="nf-home-points">@foreach ($h('newsrooms.points') as $point)<li>{{ $point }}</li>@endforeach</ul>
            <a class="nf-home-more" href="{{ $features }}">{{ $h('newsrooms.link') }}<x-icon name="arrow-right" :size="16" /></a>
        </div>
        <div class="nf-home-audience nf-home-audience--dev" data-bs-theme="dark">
            <h2 class="nf-home-h2">{{ $h('developers.title') }}</h2>
            <p>{{ $h('developers.text') }}</p>
            <figure class="nf-home-code">
                <figcaption>{{ $h('developers.code_label') }}</figcaption>
                <pre tabindex="0"><code><span class="nf-home-code__prompt">$</span> git clone {{ $repository }}.git
<span class="nf-home-code__prompt">$</span> composer install && npm ci && npm run build
<span class="nf-home-code__prompt">$</span> php artisan newsforge:check
<span class="nf-home-code__prompt">$</span> php artisan newsforge:install --demo</code></pre>
            </figure>
            <ul class="nf-home-points">@foreach ($h('developers.points') as $point)<li>{{ $point }}</li>@endforeach</ul>
            <a class="nf-home-more" href="{{ $h('developers.href') }}">{{ $h('developers.link') }}<x-icon name="arrow-right" :size="16" /></a>
        </div>
    </section>

    <section class="nf-container nf-home-eu" aria-labelledby="eu-title">
        <div class="nf-home-eu__intro">
            <h2 class="nf-home-h2" id="eu-title">{{ $h('eu.title') }}</h2>
            <p>{{ $h('eu.text') }}</p>
            <a class="nf-home-more" href="{{ $h('eu.href') }}">{{ $h('eu.link') }}<x-icon name="arrow-right" :size="16" /></a>
        </div>
        <dl class="nf-home-eu__list">
            @foreach ($h('eu.items') as $rule)
                <div><dt>{{ $rule['name'] }}</dt><dd>{{ $rule['text'] }}</dd></div>
            @endforeach
        </dl>
    </section>

    @if ($stories !== [])
        <section class="nf-container nf-home-news" aria-labelledby="news-title">
            <h2 class="nf-section-heading" id="news-title">{{ $h('news.title') }}</h2>
            <ol class="nf-home-news__list">
                @foreach ($stories as $story)
                    <li><x-public.story-card :story="$story" variant="text" :heading-level="3" /></li>
                @endforeach
            </ol>
        </section>
    @endif

    <section class="nf-container nf-home-close" aria-labelledby="close-title">
        <h2 class="nf-home-close__title" id="close-title">{{ $h('close.title') }}<span class="nf-dot" aria-hidden="true"></span></h2>
        <p>{{ $h('close.text') }}</p>
        <div class="nf-home-actions">
            <a class="nf-button nf-button--primary" href="{{ $h('hero.install_href') }}">{{ $h('hero.install') }}<x-icon name="arrow-right" :size="20" /></a>
            <a class="nf-button nf-button--outline" href="{{ $repository }}">{{ $h('hero.source') }}</a>
        </div>
    </section>
</x-layouts.public>
