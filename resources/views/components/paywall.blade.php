@php use App\Modules\Membership\Data\AccessDecision; @endphp
@if ($reason === AccessDecision::REGISTRATION)
    {{-- The registration wall (mockups/ScreenRegWallMobile): a free account, by e-mail link first. --}}
    <section class="nf-wall" aria-labelledby="wall-title">
        <p class="nf-wall__count" role="status">{!! __('membership.paywall.read', ['used' => '<strong>'.$decision->used.'</strong>', 'limit' => $decision->limit, 'month' => e($month)]) !!}</p>
        <h2 class="nf-wall__title" id="wall-title">{{ __('membership.paywall.register_title') }}</h2>
        <p class="nf-wall__text">{{ __('membership.paywall.register_text') }}</p>
        <form method="POST" action="{{ $link }}" class="nf-wall__form">
            @csrf
            <input type="hidden" name="next" value="{{ $back }}">
            <label for="wall-email">{{ __('audience.fields.email') }}</label>
            <input id="wall-email" name="email" type="email" autocomplete="email" required maxlength="190">
            <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('audience.send_link') }}</button>
        </form>
        @if ($providers !== [])
            <div class="nf-auth__or" aria-hidden="true"><span>{{ __('audience.or') }}</span></div>
            <ul class="nf-auth__providers">
                @foreach ($providers as $provider)
                    <li><a class="nf-button nf-button--outline nf-button--block" href="{{ $social }}/{{ $provider->key }}"><x-icon :name="'brand-'.$provider->key" :size="20" />{{ __('audience.continue_with', ['provider' => $provider->name]) }}</a></li>
                @endforeach
            </ul>
        @endif
        <p class="nf-wall__links">{{ __('audience.have_account') }} <a href="{{ $signIn }}">{{ __('audience.sign_in') }}</a>@if ($offers !== []) · <a href="{{ $join }}">{{ __('membership.paywall.want_all') }}</a>@endif</p>
        <p class="nf-wall__note">{{ __('audience.terms_note') }}</p>
    </section>
@else
    {{-- The membership ask (mockups/ScreenPaywall), under the story's first paragraphs. --}}
    <section class="nf-wall" aria-labelledby="wall-title">
        @if ($reason === AccessDecision::METER)
            <p class="nf-wall__count" role="status">{!! __('membership.paywall.read', ['used' => '<strong>'.$decision->used.'</strong>', 'limit' => $decision->limit, 'month' => e($month)]) !!}</p>
        @else
            <span class="nf-label nf-label--premium">{{ __('content.public.premium_label') }}</span>
        @endif
        <h2 class="nf-wall__title" id="wall-title">{{ $reason === AccessDecision::METER ? __('membership.paywall.meter_title') : __('membership.paywall.premium_title') }}</h2>
        <p class="nf-wall__text">{{ __('membership.paywall.text') }}</p>
        @if ($offers === [])
            @if ($signIn)<p class="nf-wall__links"><a href="{{ $signIn }}">{{ __('membership.paywall.already') }}</a></p>@endif
        @else
            @php($chosen = collect($offers)->firstWhere('featured', true) ?? $offers[0])
            <form method="GET" action="{{ $join }}" class="nf-wall__form">
                <fieldset class="nf-plans nf-plans--compact">
                    <legend class="visually-hidden">{{ __('membership.join.plan') }}</legend>
                    @foreach ($offers as $offer)
                        <label class="nf-plan">
                            <span class="nf-plan__head"><input type="radio" name="plan" value="{{ $offer->id }}" @checked($offer->id === $chosen->id)><span class="nf-plan__name">{{ $offer->name }}</span></span>
                            <span class="nf-plan__price">{{ $offer->price }}<span> / {{ $offer->every }}</span></span>
                        </label>
                    @endforeach
                </fieldset>
                @if ($chosen->benefits !== [])<ul class="nf-benefits">@foreach ($chosen->benefits as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
                <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('membership.join.join') }}</button>
            </form>
            <p class="nf-wall__links"><span>{{ __('membership.paywall.cancel_any_time') }}</span>@unless ($signedIn)<a href="{{ $signIn }}">{{ __('membership.paywall.already') }}</a>@endunless</p>
        @endif
    </section>
@endif
