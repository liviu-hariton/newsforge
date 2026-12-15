{{-- A story taken down for a legal reason, with a notice (410). Nothing about the story itself: not its headline, not its author. --}}
<x-layouts.public :title="__('content.takedown.public_title')" robots="noindex, follow">
    <div class="nf-container nf-error">
        <h1 class="nf-error__title">{{ __('content.takedown.public_title') }}<span class="nf-error__dot" aria-hidden="true"></span></h1>
        <p class="nf-error__text">{{ __('content.takedown.public_text', ['date' => $date->timezone(config('app.timezone'))->locale($locale)->translatedFormat('j F Y')]) }}</p>
        <p class="nf-error__actions"><a class="nf-button nf-button--dark" href="{{ url('/') }}">{{ __('public.errors.home') }}</a></p>
        <p class="nf-error__status">{{ __('public.errors.status', ['code' => 410]) }}</p>
    </div>
</x-layouts.public>
