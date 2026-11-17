<x-layouts.public :title="$title" robots="noindex, nofollow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ $title }}</h1>
        <p class="nf-auth__intro">{{ $text }}</p>
        <p><a href="{{ $back }}">{{ __('newsletters.public.back') }}</a></p>
    </div>
</x-layouts.public>
