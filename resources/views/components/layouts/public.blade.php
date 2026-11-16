@props(['title', 'robots' => null])
{{--
    The public page. Server-rendered; the theme follows the reader's colour
    scheme (light is primary). Phase 1 adds the header, menus and footer links.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($robots)<meta name="robots" content="{{ $robots }}">@endif
    <meta name="theme-color" content="#FAF9F7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0E1116" media="(prefers-color-scheme: dark)">
    <title>{{ $title }}</title>
    <script>document.documentElement.setAttribute('data-bs-theme', window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');</script>
    <link rel="icon" href="{{ asset('newsforge/favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('newsforge/favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ Vite::asset('resources/fonts/source-serif-4/source-serif-4-var-roman.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/scss/public/public.scss'])
</head>
<body class="nf-public">
    {{ $slot }}
</body>
</html>
