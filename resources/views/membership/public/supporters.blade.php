<x-layouts.public :title="__('membership.donate.supporters_title')" :description="__('membership.donate.supporters_intro')" :canonical="$canonical">
    <div class="nf-container nf-listing">
        <h1 class="nf-listing__title">{{ __('membership.donate.supporters_title') }}</h1>
        <p class="nf-join__intro">{{ __('membership.donate.supporters_intro') }}</p>
        @if ($names === [])
            <p class="nf-account__empty">{{ __('membership.donate.supporters_empty') }}</p>
        @else
            <ul class="nf-supporters">@foreach ($names as $name)<li>{{ $name }}</li>@endforeach</ul>
        @endif
        <p><a class="nf-button nf-button--primary" href="{{ $donate }}">{{ __('membership.donate.title') }}</a></p>
    </div>
</x-layouts.public>
