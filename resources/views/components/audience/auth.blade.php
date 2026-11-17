@props(['title', 'intro' => null])
{{-- Sign-in, sign-up and password pages: one narrow column, never indexed. --}}
<x-layouts.public :title="$title" robots="noindex, nofollow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ $title }}</h1>
        @if ($intro)<p class="nf-auth__intro">{{ $intro }}</p>@endif
        @include('audience.partials.flash')
        {{ $slot }}
    </div>
</x-layouts.public>
