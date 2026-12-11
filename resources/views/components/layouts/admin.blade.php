@props(['title'])
{{--
    The admin page. Slots: breadcrumbs (above the title), heading (the title's
    markup when it needs more than text, e.g. a mono number and its status),
    subtitle (one line under it), actions (right of the title: one primary
    button per view), and the page body.
    <x-layouts.admin :title="__('orders.title')">…</x-layouts.admin>
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FAF9F7" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0E1116" media="(prefers-color-scheme: dark)">
    <title>{{ $title }} · Newsforge</title>
    @include('partials.admin.theme-script')
    <link rel="icon" href="{{ asset('newsforge/favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('newsforge/favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('newsforge/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('newsforge/site.webmanifest') }}">
    @vite(['resources/scss/admin/admin.scss', 'resources/js/admin/admin.js'])
    @livewireStyles
</head>
<body>
    <a class="visually-hidden-focusable btn btn-primary position-absolute top-0 start-0 m-2 z-3" href="#content">{{ __('platform.admin.skip_to_content') }}</a>

    <div class="page">
        @include('partials.admin.sidebar')

        <div class="page-wrapper">
            @include('demo.banner')
            @include('partials.admin.header')

            <main id="content" tabindex="-1">
                <div class="page-header d-print-none">
                    <div class="container-xl">
                        {{ $breadcrumbs ?? '' }}
                        <div class="row g-2 align-items-center">
                            <div class="col">
                                <h1 class="page-title">{{ $heading ?? $title }}</h1>
                                @isset($subtitle)<div class="page-subtitle text-secondary mt-1">{{ $subtitle }}</div>@endisset
                            </div>
                            @isset($actions)
                                <div class="col-auto ms-auto d-print-none">
                                    <div class="btn-list">{{ $actions }}</div>
                                </div>
                            @endisset
                        </div>
                    </div>
                </div>

                <div class="page-body">
                    <div class="container-xl">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>
    </div>

    @include('partials.admin.confirm')
    @livewireScripts
</body>
</html>
