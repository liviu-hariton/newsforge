{{-- The demo install's notice on every page (public site, admin, sign-in screens): what this is, one-click sign-ins and the shared credentials. Nothing on any other install. --}}
@php($demo = app(\App\Support\Demo\DemoAccounts::class))
@if ($demo->enabled())
    @php($samePassword = $demo->password('owner') === $demo->password('reader'))
    <aside class="nf-demo" aria-label="{{ __('demo.banner.region') }}">
        <div class="nf-demo__inner">
            <p class="nf-demo__text"><span class="nf-demo__label">{{ __('demo.banner.label') }}</span> {{ __('demo.banner.text') }}</p>
            <div class="nf-demo__actions">
                @if (auth('web')->check())
                    <a class="nf-demo__button" href="{{ route('admin.dashboard') }}">{{ __('demo.banner.open_admin') }}</a>
                @else
                    <form method="POST" action="{{ route('demo.sign-in', ['role' => 'owner']) }}">
                        @csrf
                        <button type="submit" class="nf-demo__button">{{ __('demo.banner.sign_in_owner') }}</button>
                    </form>
                @endif
                @if (auth('reader')->check())
                    <a class="nf-demo__button" href="{{ app(\App\Modules\Audience\Contracts\ReaderPages::class)->url('account', app()->getLocale()) }}">{{ __('demo.banner.open_account') }}</a>
                @else
                    <form method="POST" action="{{ route('demo.sign-in', ['role' => 'reader']) }}">
                        @csrf
                        <button type="submit" class="nf-demo__button">{{ __('demo.banner.sign_in_reader') }}</button>
                    </form>
                @endif
            </div>
            <div class="nf-demo__credentials">
                <span class="nf-demo__lead">{{ __('demo.banner.credentials') }}</span>
                <dl>
                    <div><dt>{{ __('demo.banner.owner') }}</dt><dd><code>{{ $demo->email('owner') }}</code>@unless ($samePassword) <code>{{ $demo->password('owner') }}</code>@endunless</dd></div>
                    <div><dt>{{ __('demo.banner.reader') }}</dt><dd><code>{{ $demo->email('reader') }}</code>@unless ($samePassword) <code>{{ $demo->password('reader') }}</code>@endunless</dd></div>
                    @if ($samePassword)
                        <div><dt>{{ __('demo.banner.password') }}</dt><dd><code>{{ $demo->password('owner') }}</code></dd></div>
                    @endif
                </dl>
            </div>
        </div>
    </aside>
@endif
