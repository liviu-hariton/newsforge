<x-layouts.public :title="$title" robots="noindex, nofollow">
    <div class="nf-container nf-guest">
        <h1 class="nf-account__title">{{ $title }}</h1>
        @include('audience.partials.flash')
        @include('listings.public.partials.renew')
    </div>
</x-layouts.public>
