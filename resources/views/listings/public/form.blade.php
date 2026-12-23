<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    <p class="nf-auth__intro">{{ __('listings.form.intro.'.$type) }}@if ($listing->exists && $listing->status === 'published') {{ __('listings.form.edit_note') }}@endif</p>

    @if (! $reader->verified)
        <p class="nf-notice nf-notice--warn" role="status">{{ __('listings.form.verify_first') }}</p>
    @elseif (! $listing->exists && $offers === [])
        <p class="nf-account__empty">{{ __('listings.form.no_plans') }}</p>
    @else
        @include('listings.public.partials.form')
    @endif
</x-audience.account>
