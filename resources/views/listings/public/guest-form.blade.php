{{-- Posting without an account. Once sent, the page only says where to look for the link. --}}
@php($sentTo = $listing->exists ? null : session('listing_sent_to'))
<x-layouts.public :title="$title" robots="noindex, nofollow">
    <div class="nf-container nf-guest">
        @if ($sentTo)
            <h1 class="nf-account__title">{{ __('listings.guest.check_title') }}</h1>
            <p class="nf-notice nf-notice--ok" role="status">{{ __('listings.guest.check_text', ['email' => $sentTo]) }}</p>
            <p class="nf-auth__intro">{{ __('listings.guest.check_help', ['hours' => \App\Modules\Listings\Actions\PruneListings::UNCONFIRMED_HOURS]) }}</p>
            <p><a href="{{ $back }}">{{ __('listings.public.see_all.'.$type) }}</a></p>
        @else
            <h1 class="nf-account__title">{{ $title }}</h1>
            @if (session('listing_status'))<p class="nf-notice nf-notice--ok" role="status">{{ session('listing_status') }}</p>@endif
            @include('audience.partials.flash')
            <p class="nf-auth__intro">{{ __('listings.form.intro.'.$type) }}@if ($listing->exists && $listing->status === 'published') {{ __('listings.form.edit_note') }}@endif</p>
            @if ($account)
                <p class="nf-auth__intro">{{ __($more ? 'listings.guest.account_more' : 'listings.guest.account_hint') }} <a href="{{ $account }}">{{ __('listings.guest.sign_in') }}</a></p>
            @endif

            @if (! $listing->exists && $offers === [])
                <p class="nf-account__empty">{{ __($more ? 'listings.guest.account_only' : 'listings.form.no_plans') }}</p>
            @else
                @include('listings.public.partials.form', ['guest' => true])
            @endif

            @unless ($listing->exists)
                <details class="nf-guest__lost" @if ($errors->listing_links->any()) open @endif>
                    <summary>{{ __('listings.guest.lost') }}</summary>
                    <form method="POST" action="{{ route('listings.links') }}" novalidate>
                        @csrf
                        <div class="nf-field"><label for="link-email">{{ __('audience.fields.email') }}</label><input id="link-email" name="link_email" type="email" required maxlength="190" autocomplete="email" value="{{ old('link_email') }}" @if ($errors->listing_links->any()) aria-invalid="true" aria-describedby="link-email-error" @endif>@if ($errors->listing_links->any())<p class="nf-field__error" id="link-email-error">{{ $errors->listing_links->first() }}</p>@endif</div>
                        <button type="submit" class="nf-button nf-button--outline">{{ __('listings.guest.lost_send') }}</button>
                    </form>
                </details>
            @endunless
        @endif
    </div>
</x-layouts.public>
