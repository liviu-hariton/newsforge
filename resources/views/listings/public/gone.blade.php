<x-layouts.public :title="__('listings.public.gone_title')" robots="noindex, follow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ __('listings.public.gone_title') }}</h1>
        <p class="nf-auth__intro">{{ __('listings.public.gone_text.'.$listing->type) }}</p>
        <p><a class="nf-button nf-button--primary" href="{{ $list }}">{{ __('listings.public.see_all.'.$listing->type) }}</a></p>
    </div>
</x-layouts.public>
