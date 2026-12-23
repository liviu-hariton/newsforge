<p class="nf-auth__intro">{{ __('listings.renew.intro', ['title' => $listing->title]) }}@if ($listing->expires_at?->isFuture()) {{ __('listings.renew.keeps', ['date' => $listing->expires_at->timezone(config('app.timezone'))->locale($locale)->translatedFormat('j F Y')]) }}@endif</p>
@if ($offers === [])
    <p class="nf-account__empty">{{ __('listings.form.no_plans') }}</p>
@else
    <form method="POST" action="{{ $action }}" class="nf-lform" novalidate>
        @csrf
        @include('listings.public.partials.plan-choice')
        @include('listings.public.partials.pay', ['renewing' => true])
        <div class="nf-lform__submit">
            <button type="submit" class="nf-button nf-button--primary">{{ __('listings.renew.submit') }}</button>
            <a href="{{ $back }}">{{ __('listings.form.cancel') }}</a>
        </div>
    </form>
@endif
