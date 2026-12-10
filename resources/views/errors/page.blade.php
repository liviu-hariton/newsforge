@php
    /*
     * Every error page. The public chrome comes with the layout when the
     * newsroom can be read; when it cannot (the database is down, the
     * install has not run), the page stands alone with the same text.
     */
    $code = (int) $code;
    $key = in_array($code, [403, 404, 410, 419, 429, 500, 503], true) ? (string) $code : ($code >= 500 ? '5xx' : '4xx');
    $locale = app()->getLocale();
    $home = rescue(static fn (): string => url(resolve(\App\Modules\Platform\Contracts\Editions::class)->prefix($locale) ?: '/'), url('/'), report: false);
    $search = in_array($code, [404, 410], true) ? rescue(static fn (): string => resolve(\App\Modules\Search\Contracts\SearchPages::class)->url($locale), null, report: false) : null;
@endphp
<x-layouts.public :title="__('public.errors.'.$key.'.title')" robots="noindex, follow">
    <div class="nf-container nf-error">
        <h1 class="nf-error__title">{{ __('public.errors.'.$key.'.title') }}<span class="nf-error__dot" aria-hidden="true"></span></h1>
        <p class="nf-error__text">{{ __('public.errors.'.$key.'.text') }}</p>

        @if ($search)
            <form class="nf-search__form nf-error__search" role="search" method="GET" action="{{ $search }}">
                <div class="nf-search__bar">
                    <label for="error-q" class="visually-hidden">{{ __('public.errors.search_label') }}</label>
                    <input id="error-q" class="nf-search__input" type="search" name="q" maxlength="200" autocomplete="off" enterkeyhint="search">
                    <button type="submit" class="nf-search__submit">{{ __('public.errors.search_submit') }}</button>
                </div>
            </form>
        @endif

        <p class="nf-error__actions">
            @if ($code === 419)
                <a class="nf-button nf-button--dark" href="{{ url()->previous($home) }}">{{ __('public.errors.back') }}</a>
            @elseif ($code !== 503)
                <a @class(['nf-button', 'nf-button--outline' => $search, 'nf-button--dark' => ! $search]) href="{{ $home }}">{{ __('public.errors.home') }}</a>
            @endif
        </p>

        <p class="nf-error__status">{{ __('public.errors.status', ['code' => $code]) }}</p>
    </div>
</x-layouts.public>
