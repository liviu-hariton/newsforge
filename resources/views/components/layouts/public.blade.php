@props([
    'title',
    'description' => null,
    'canonical' => null,
    'robots' => null,
    'alternates' => [],
    'image' => null,
    'type' => 'website',
    'jsonLd' => [],
    'chrome' => true,
])
{{--
    The public page (mockups/PublicChrome). Server-rendered; the theme follows
    the reader's colour scheme, light first. $chrome comes from
    App\View\Composers\PublicChrome. Pass :chrome="false" for bare pages.
--}}
@php
    /** @var array<string, mixed> $c */
    $c = $site ?? [];
    $newsroom = $c['newsroom'] ?? null;
    $locale = $c['locale'] ?? app()->getLocale();
    $fullTitle = $newsroom && $title !== $newsroom->name ? $title.' · '.$newsroom->name : $title;
    /** @var \App\Modules\Audience\Data\ReaderView|null $reader */
    $reader = $c['reader'] ?? null;
    $theme = $reader !== null && $reader->theme !== 'auto' ? $reader->theme : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" data-bs-theme="{{ $theme ?? 'light' }}" data-consent="{{ implode(' ', $c['consent'] ?? []) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    @if ($description)<meta name="description" content="{{ $description }}">@endif
    @if ($robots)<meta name="robots" content="{{ $robots }}">@endif
    @isset($c['tdmReserved'])<meta name="tdm-reservation" content="{{ $c['tdmReserved'] ? 1 : 0 }}">@if ($c['tdmPolicy'])<meta name="tdm-policy" content="{{ $c['tdmPolicy'] }}">@endif @endisset
    @if (($canonical ?? null) && $type === 'article')<link rel="alternate" type="text/markdown" href="{{ $canonical }}.md">@endif
    <link rel="alternate" type="application/rss+xml" href="{{ url('feed') }}">
    @if ($canonical)<link rel="canonical" href="{{ $canonical }}">@endif
    @if (count($alternates) > 1)
        @foreach ($alternates as $hreflang => $href)<link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">@endforeach
        <link rel="alternate" hreflang="x-default" href="{{ reset($alternates) }}">
    @endif
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:title" content="{{ $title }}">
    @if ($description)<meta property="og:description" content="{{ $description }}">@endif
    @if ($canonical)<meta property="og:url" content="{{ $canonical }}">@endif
    @if ($newsroom)<meta property="og:site_name" content="{{ $newsroom->name }}">@endif
    <meta property="og:locale" content="{{ $locale === 'ro' ? 'ro_RO' : 'en_GB' }}">
    @if ($image)<meta property="og:image" content="{{ $image }}"><meta name="twitter:card" content="summary_large_image">@endif
    <meta name="theme-color" content="#FAF9F7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0E1116" media="(prefers-color-scheme: dark)">
    @if ($theme === null)<script>document.documentElement.setAttribute('data-bs-theme', window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');</script>@endif
    <link rel="icon" href="{{ asset('newsforge/favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('newsforge/favicon.svg') }}" type="image/svg+xml">
    {{-- The body serif is the main text on stories only; elsewhere a preload would compete with the lead image. --}}
    @if ($type === 'article')<link rel="preload" href="{{ Vite::asset('resources/fonts/source-serif-4/source-serif-4-var-roman.woff2') }}" as="font" type="font/woff2" crossorigin>@endif
    @vite(['resources/scss/public/public.scss', 'resources/js/public.js'])
    @foreach ($jsonLd as $graph)
        <script type="application/ld+json">{!! json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach
    {{ $head ?? '' }}
</head>
<body @class(['nf-public', 'nf-large-text' => $reader?->largeText])>
    <a class="nf-skip" href="#content">{{ __('public.skip') }}</a>
    @include('demo.banner')

    @if ($chrome && $newsroom)
        <header class="nf-site-header">
            <div class="nf-utility">
                <div class="nf-container nf-utility__inner">
                    <span class="nf-utility__date">{{ $c['today'] }}</span>
                    @if (count($c['editions']) > 1)
                        <nav class="nf-utility__editions" aria-label="{{ __('public.editions') }}">
                            @foreach ($c['editions'] as $edition)
                                <a href="{{ $alternates[$edition] ?? $c['homes'][$edition] }}" hreflang="{{ $edition }}" lang="{{ $edition }}" @if ($edition === $locale) aria-current="true" @endif>{{ strtoupper($edition) }}</a>
                            @endforeach
                        </nav>
                    @endif
                </div>
            </div>

            <div class="nf-container nf-masthead">
                <a class="nf-masthead__name" href="{{ $c['home'] }}" @if (request()->url() === $c['home']) aria-current="page" @endif>
                    @if ($newsroom->logoUrl)<img src="{{ $newsroom->logoUrl }}" alt="{{ $newsroom->name }}" height="40" @class(['nf-masthead__logo--light' => $newsroom->logoDarkUrl])>@if ($newsroom->logoDarkUrl)<img class="nf-masthead__logo--dark" src="{{ $newsroom->logoDarkUrl }}" alt="{{ $newsroom->name }}" height="40">@endif @else{{ $newsroom->name }}@endif
                </a>
                <div class="nf-masthead__tools">
                    @if ($c['search'] ?? null)
                        <a class="nf-masthead__search" href="{{ $c['search'] }}"><x-icon name="search" :size="20" /><span class="nf-masthead__label">{{ __('public.search') }}</span></a>
                    @endif
                    @if ($reader)
                        <a class="nf-masthead__account" href="{{ $c['account'] }}" @if (str_starts_with(request()->url(), $c['account'])) aria-current="page" @endif><x-icon name="user-circle" :size="20" /><span class="nf-masthead__label">{{ __('audience.account') }}</span></a>
                    @elseif ($c['signIn'] ?? null)
                        <a class="nf-masthead__account" href="{{ $c['signIn'] }}"><x-icon name="user" :size="20" /><span class="nf-masthead__label">{{ __('audience.sign_in') }}</span></a>
                    @endif
                </div>
            </div>

            @if ($c['menu'] !== [])
                <nav class="nf-sections" aria-label="{{ __('public.sections') }}">
                    {{-- Wide screens: a plain list. Phones: the same links behind a menu button that works without JavaScript. --}}
                    <ul class="nf-container nf-sections__list nf-sections__list--wide">
                        @foreach ($c['menu'] as $link)
                            <li><a href="{{ $link->url }}" @if (request()->url() === $link->url) aria-current="page" @endif>{{ $link->label }}</a></li>
                        @endforeach
                    </ul>
                    <details class="nf-sections__menu">
                        <summary class="nf-sections__toggle"><x-icon name="menu-2" :size="20" />{{ __('public.menu') }}</summary>
                        <ul class="nf-container nf-sections__list">
                            <li><a href="{{ $c['home'] }}">{{ __('public.home') }}</a></li>
                            @foreach ($c['menu'] as $link)
                                <li><a href="{{ $link->url }}" @if (request()->url() === $link->url) aria-current="page" @endif>{{ $link->label }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                </nav>
            @endif
        </header>

        @if ($c['banner'])
            @php($banner = $c['banner'])
            <div @class(['nf-banner', 'nf-banner--'.$banner->kind->value]) role="region" aria-label="{{ $banner->kind->label() }}">
                <div class="nf-container nf-banner__inner">
                    <span class="nf-banner__kind">{{ $banner->kind->label() }}</span>
                    @if ($banner->url)<a class="nf-banner__text" href="{{ $banner->url }}">{{ $banner->text }}</a>@else<span class="nf-banner__text">{{ $banner->text }}</span>@endif
                    <time class="nf-banner__time" datetime="{{ $banner->startsAt->toIso8601String() }}">{{ $banner->startsAt->locale($locale)->diffForHumans() }}</time>
                </div>
            </div>
        @endif
    @endif

    <main id="content" tabindex="-1">
        {{ $slot }}
    </main>

    @if ($chrome && $newsroom)
        <footer class="nf-site-footer">
            <div class="nf-container nf-site-footer__inner">
                <div class="nf-site-footer__about">
                    <p class="nf-site-footer__name">{{ $newsroom->name }}</p>
                    @if ($newsroom->tagline)<p>{{ $newsroom->tagline }}</p>@endif
                    {{-- Extra lines an add-on gives the footer (the project website's "Buy me a beer"); none on a newsroom's own install. --}}
                    @foreach ($footerAbout ?? [] as $partial)@include($partial)@endforeach
                </div>
                @php($transparency = array_intersect_key($c['trust'], array_flip(['ownership', 'corrections_policy', 'ethics_policy', 'diversity_policy', 'feedback_policy', 'accessibility', 'community_rules'])))
                @if ($transparency !== [] || ($c['corrections'] ?? null))
                    <nav aria-labelledby="footer-transparency">
                        <h2 class="nf-site-footer__heading" id="footer-transparency">{{ __('public.transparency') }}</h2>
                        <ul>
                            @foreach ($transparency as $link)<li><a href="{{ $link['url'] }}">{{ $link['title'] }}</a></li>@endforeach
                            @if ($c['corrections'] ?? null)<li><a href="{{ $c['corrections'] }}">{{ __('public.corrections') }}</a></li>@endif
                        </ul>
                    </nav>
                @endif
                @if (($c['listings'] ?? []) !== [])
                    <nav aria-labelledby="footer-listings">
                        <h2 class="nf-site-footer__heading" id="footer-listings">{{ __('public.community') }}</h2>
                        <ul>
                            @foreach ($c['listings'] as $kind => $url)<li><a href="{{ $url }}">{{ __('listings.public.titles.'.$kind) }}</a></li>@endforeach
                        </ul>
                    </nav>
                @endif
                @php($team = array_intersect_key($c['trust'], array_flip(['about', 'masthead', 'contact', 'terms', 'privacy'])))
                @if ($team !== [] || $c['footerMenu'] !== [] || ($c['tips'] ?? null) || ($c['questions'] ?? null) || ($c['photos'] ?? null) || ($c['newsletters'] ?? null))
                    <nav aria-labelledby="footer-newsroom">
                        <h2 class="nf-site-footer__heading" id="footer-newsroom">{{ __('public.newsroom') }}</h2>
                        <ul>
                            @foreach ($team as $link)<li><a href="{{ $link['url'] }}">{{ $link['title'] }}</a></li>@endforeach
                            @foreach ($c['footerMenu'] as $link)<li><a href="{{ $link->url }}">{{ $link->label }}</a></li>@endforeach
                            @if ($c['newsletters'] ?? null)<li><a href="{{ $c['newsletters'] }}">{{ __('newsletters.public.footer') }}</a></li>@endif
                            @if ($c['tips'] ?? null)<li><a href="{{ $c['tips'] }}">{{ __('tips.footer') }}</a></li>@endif
                            @if ($c['questions'] ?? null)<li><a href="{{ $c['questions'] }}">{{ __('engagement.questions.public.footer') }}</a></li>@endif
                            @if ($c['photos'] ?? null)<li><a href="{{ $c['photos'] }}">{{ __('submissions.public.footer') }}</a></li>@endif
                        </ul>
                    </nav>
                @endif
            </div>
            <div class="nf-container nf-site-footer__legal">
                <p>{{ __('public.rights', ['year' => now()->year, 'name' => $newsroom->legalName ?? $newsroom->name]) }}@if ($newsroom->address) · {{ $newsroom->address }}@endif</p>
                @if ($c['cookies'] ?? null)<p><a href="{{ $c['cookies'] }}">{{ __('consent.footer') }}</a></p>@endif
                @include('push.footer', ['push' => $c['push'] ?? null, 'locale' => $c['locale'] ?? app()->getLocale(), 'reader' => $c['reader'] ?? null])
                @if ($newsroom->showPoweredBy)<p class="nf-site-footer__powered"><a href="https://newsforge.eu/">{{ __('public.published_with') }}</a></p>@endif
            </div>
        </footer>
    @endif
    <x-consent-banner />
</body>
</html>
