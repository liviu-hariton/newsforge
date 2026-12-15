@props(['title', 'section', 'pages', 'locale', 'reader'])
{{-- The reader's account (mockups/PublicPages › account): a menu of its pages beside the page. Never indexed. --}}
<x-layouts.public :title="$title" robots="noindex, nofollow">
    <div class="nf-container nf-account">
        <nav class="nf-account__nav" aria-label="{{ __('audience.nav.label') }}">
            <p class="nf-account__who"><strong>{{ $reader->name }}</strong><span>{{ $reader->email }}</span></p>
            <ul>
                @foreach (['saved', 'following', 'history'] as $page)
                    <li><a href="{{ $pages->url($page, $locale) }}" @if ($page === $section) aria-current="page" @endif>{{ __('audience.nav.'.$page) }}</a></li>
                @endforeach
                <li><a href="{{ app(\App\Modules\Membership\Support\MembershipPages::class)->url('account', $locale) }}" @if ($section === 'membership') aria-current="page" @endif>{{ __('membership.account.title') }}</a></li>
                <li><a href="{{ app(\App\Modules\Newsletters\Contracts\NewsletterPages::class)->account($locale) }}" @if ($section === 'newsletters') aria-current="page" @endif>{{ __('newsletters.account.title') }}</a></li>
                <li><a href="{{ url(app(\App\Modules\Platform\Contracts\Editions::class)->prefix($locale).'/'.($locale === 'ro' ? 'cont/comentarii' : 'account/comments')) }}" @if ($section === 'comments') aria-current="page" @endif>{{ __('comments.account.title') }}</a></li>
                <li><a href="{{ app(\App\Modules\Listings\Support\ListingPages::class)->url('account', $locale) }}" @if ($section === 'listings') aria-current="page" @endif>{{ __('listings.account.title') }}</a></li>
                @if ($photos = app(\App\Modules\Submissions\Contracts\SubmissionPage::class)->url($locale, 'account'))<li><a href="{{ $photos }}" @if ($section === 'photos') aria-current="page" @endif>{{ __('submissions.account.title') }}</a></li>@endif
                @foreach (['preferences', 'data'] as $page)
                    <li><a href="{{ $pages->url($page, $locale) }}" @if ($page === $section) aria-current="page" @endif>{{ __('audience.nav.'.$page) }}</a></li>
                @endforeach
            </ul>
            <form method="POST" action="{{ $pages->url('logout', $locale) }}">
                @csrf
                <button type="submit" class="nf-account__signout"><x-icon name="logout" :size="18" />{{ __('audience.sign_out') }}</button>
            </form>
        </nav>
        <div class="nf-account__main">
            @include('audience.partials.flash')
            @unless ($reader->verified)
                <form method="POST" action="{{ $pages->url('verify', $locale) }}" class="nf-notice nf-notice--warn">
                    @csrf
                    <span>{{ __('audience.unverified', ['email' => $reader->email]) }}</span>
                    <button type="submit" class="nf-link-button">{{ __('audience.resend') }}</button>
                </form>
            @endunless
            <h1 class="nf-account__title">{{ $title }}</h1>
            {{ $slot }}
        </div>
    </div>
</x-layouts.public>
