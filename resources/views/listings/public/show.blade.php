@php
    use App\Support\MoneyFormat;
    use App\Modules\Listings\Support\Text;
    $tz = config('app.timezone');
    $first = $photos[0] ?? null;
    $address = implode(', ', array_unique(array_filter([$listing->street, $listing->locality, $listing->region])));
    $map = $listing->latitude !== null && $listing->longitude !== null
        ? 'https://www.openstreetmap.org/?mlat='.$listing->latitude.'&mlon='.$listing->longitude.'#map=16/'.$listing->latitude.'/'.$listing->longitude
        : ($address !== '' ? 'https://www.openstreetmap.org/search?query='.rawurlencode(implode(', ', array_filter([$listing->venue, $address]))) : null);
    $closes = $listing->deadline && $listing->expires_at ? $listing->deadline->endOfDay()->min($listing->expires_at) : ($listing->deadline ?? $listing->expires_at);
    $reader = app(\App\Modules\Audience\Contracts\ReaderAccounts::class)->current();
@endphp
<x-layouts.public :title="$listing->title" :description="\Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $listing->body), 160)" :canonical="$canonical" :robots="$robots" :image="$first['large'] ?? $first['card'] ?? null" :json-ld="$jsonLd">
    <div class="nf-container nf-entry">
        <nav class="nf-breadcrumbs" aria-label="{{ __('content.public.breadcrumb') }}">
            <ol>
                <li><a href="{{ $list }}">{{ __('listings.public.titles.'.$type) }}</a></li>
                @if ($listing->category)<li><a href="{{ $list }}?category={{ $listing->category->slug }}">{{ $listing->category->nameIn($locale) }}</a></li>@endif
            </ol>
        </nav>

        @if ($preview)<p class="nf-notice nf-notice--warn" role="status">{{ __('listings.public.preview.'.$listing->status) }}</p>@endif
        @if ($ended)<p class="nf-notice nf-notice--warn" role="status">{{ __('listings.public.ended') }}</p>@endif
        @if (session('listing_status'))<p class="nf-notice nf-notice--ok" role="status">{{ session('listing_status') }}</p>@endif

        <header @class(['nf-entry__head', 'nf-entry__head--dated' => $type === 'event' && $next])>
            @if ($type === 'event' && $next)
                @include('listings.public.partials.datebox', ['start' => $next['start']])
            @elseif ($type === 'job')
                <p class="nf-entry__employer">@if ($listing->employer_url)<a href="{{ $listing->employer_url }}" rel="nofollow ugc noopener" target="_blank">{{ $listing->employer }}</a>@else{{ $listing->employer }}@endif</p>
            @endif
            <div>
                @if ($listing->isFeatured())<span class="nf-lcard__promoted">{{ __('listings.public.featured') }}</span>@endif
                <h1 class="nf-entry__title">{{ $listing->title }}</h1>
                @if ($type === 'classified')
                    <p class="nf-entry__price">
                        @if ($listing->offer === 'free'){{ __('listings.public.free_item') }}@elseif ($listing->price !== null){{ MoneyFormat::format($listing->money($listing->price), $locale) }}@if ($listing->negotiable) <span>{{ __('listings.public.negotiable') }}</span>@endif @endif
                    </p>
                @endif
            </div>
        </header>

        <div class="nf-entry__layout">
            <div class="nf-entry__main">
                @if ($photos !== [])
                    <div @class(['nf-entry__photos', 'nf-entry__photos--many' => count($photos) > 1, 'nf-entry__photos--logo' => $type === 'job'])>
                        @foreach ($photos as $photo)
                            {{-- The larger sizes are made on the queue; until then the thumbnail stands in. --}}
                            @php($big = $photo['large'] ?? $photo['card'] ?? $photo['thumb'])
                            @if ($big)
                                <a href="{{ $big }}"><img src="{{ $type === 'job' ? ($photo['thumb'] ?? $big) : ($loop->first ? $big : ($photo['card'] ?? $big)) }}" alt="{{ $loop->first ? __('listings.public.photo_of', ['title' => $listing->title]) : __('listings.public.photo_n', ['n' => $loop->iteration]) }}" @if ($loop->first && $type !== 'job') fetchpriority="high" @else loading="lazy" @endif decoding="async"></a>
                            @endif
                        @endforeach
                    </div>
                @endif

                <div class="nf-entry__text">{{ Text::html($listing->body) }}</div>

                @if ($coverage !== [])
                    <section class="nf-entry__coverage" aria-labelledby="coverage-title">
                        <h2 id="coverage-title">{{ __('listings.public.coverage') }}</h2>
                        <ul class="nf-story-list">
                            @foreach ($coverage as $story)<li><a href="{{ $story->url }}">{{ $story->headline }}</a> <time datetime="{{ $story->publishedAt->toIso8601String() }}">{{ $story->publishedAt->timezone($tz)->locale($locale)->translatedFormat('j M Y') }}</time></li>@endforeach
                        </ul>
                    </section>
                @endif

                @if ($listing->isLive() && ($type !== 'job' || ! $listing->apply_url))
                    <section class="nf-entry__contact" id="contact" aria-labelledby="contact-title">
                        <h2 id="contact-title">{{ __('listings.contact.title_'.$type) }}</h2>
                        <p class="nf-field__help">{{ __('listings.contact.intro_'.$type) }}</p>
                        @if ($errors->any())<div class="nf-notice nf-notice--error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                        <form method="POST" action="{{ $contact }}" class="nf-entry__form" @if ($type === 'job') enctype="multipart/form-data" @endif novalidate>
                            @csrf
                            <div class="nf-field"><label for="c-name">{{ __('audience.fields.name') }}</label><input id="c-name" name="name" type="text" autocomplete="name" required maxlength="120" value="{{ old('name', $reader?->name) }}"></div>
                            <div class="nf-field"><label for="c-email">{{ __('audience.fields.email') }}</label><input id="c-email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email', $reader?->email) }}"></div>
                            <div class="nf-field"><label for="c-phone">{{ __('listings.fields.contact_phone') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="c-phone" name="phone" type="tel" autocomplete="tel" maxlength="40" value="{{ old('phone') }}"></div>
                            <div class="nf-field"><label for="c-message">{{ __('listings.contact.message') }}</label><textarea id="c-message" name="message" rows="5" required minlength="10" maxlength="3000">{{ old('message') }}</textarea></div>
                            @if ($type === 'job')
                                <div class="nf-field"><label for="c-cv">CV <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="c-cv" name="cv" type="file" accept=".pdf,.doc,.docx,.odt" aria-describedby="c-cv-help"><p class="nf-field__help" id="c-cv-help">{{ __('listings.contact.cv_help') }}</p></div>
                            @endif
                            <label class="nf-check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ __('listings.contact.consent_'.$type) }}</span></label>
                            <div class="nf-tips__trap" aria-hidden="true"><label for="c-website">Website</label><input id="c-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
                            <button type="submit" class="nf-button nf-button--primary">{{ __('listings.contact.send_'.$type) }}</button>
                        </form>
                    </section>
                @endif
            </div>

            <aside class="nf-entry__facts" aria-label="{{ __('listings.public.facts') }}">
                <dl>
                    @if ($type === 'event')
                        @if ($next)
                            <div><dt>{{ __('listings.public.next_date') }}</dt><dd><time datetime="{{ $next['start']->toIso8601String() }}">{{ $next['start']->timezone($tz)->locale($locale)->translatedFormat('l, j F Y') }}</time><br>@include('listings.public.partials.when', ['start' => $next['start'], 'end' => $next['end']])</dd></div>
                        @endif
                        @if ($listing->recurrence)
                            <div><dt>{{ __('listings.public.repeats_label') }}</dt><dd>{{ __('listings.public.repeats.'.$listing->recurrence) }}@if ($listing->recurrence_until), {{ __('listings.public.until', ['date' => $listing->recurrence_until->locale($locale)->translatedFormat('j F Y')]) }}@endif</dd></div>
                            @if (count($dates) > 1)
                                <div><dt>{{ __('listings.public.next_dates') }}</dt><dd><ul class="nf-entry__dates">@foreach (array_slice($dates, 1) as $date)<li><time datetime="{{ $date['start']->toIso8601String() }}">{{ $date['start']->timezone($tz)->locale($locale)->translatedFormat('D j M') }}</time></li>@endforeach</ul></dd></div>
                            @endif
                        @endif
                        <div><dt>{{ __('listings.public.where') }}</dt><dd>
                            @if ($listing->online)
                                {{ __('listings.public.online') }}@if ($listing->online_url && $listing->isLive())<br><a href="{{ $listing->online_url }}" rel="nofollow ugc noopener" target="_blank">{{ parse_url($listing->online_url, PHP_URL_HOST) }}</a>@endif
                            @else
                                @if ($listing->venue)<strong>{{ $listing->venue }}</strong><br>@endif{{ $address }}
                            @endif
                        </dd></div>
                        <div><dt>{{ __('listings.public.entry') }}</dt><dd>
                            @if ($listing->price === 0){{ __('listings.public.free_entry') }}@elseif ($listing->price !== null){{ MoneyFormat::format($listing->money($listing->price), $locale) }}@else{{ __('listings.public.see_organiser') }}@endif
                            @if ($listing->ticket_url)<br><a href="{{ $listing->ticket_url }}" rel="nofollow ugc noopener" target="_blank">{{ __('listings.public.tickets') }}</a>@endif
                        </dd></div>
                        @if ($listing->organiser)
                            <div><dt>{{ __('listings.fields.organiser') }}</dt><dd>@if ($listing->organiser_url)<a href="{{ $listing->organiser_url }}" rel="nofollow ugc noopener" target="_blank">{{ $listing->organiser }}</a>@else{{ $listing->organiser }}@endif</dd></div>
                        @endif
                    @elseif ($type === 'classified')
                        <div><dt>{{ __('listings.fields.offer') }}</dt><dd>{{ __('listings.offers.'.$listing->offer) }} · {{ __('listings.sellers.'.$listing->seller) }}</dd></div>
                        <div><dt>{{ __('listings.public.where') }}</dt><dd>{{ $address }}</dd></div>
                    @else
                        <div><dt>{{ __('listings.fields.employment') }}</dt><dd>{{ __('listings.employment.'.$listing->employment) }}</dd></div>
                        <div><dt>{{ __('listings.public.where') }}</dt><dd>{{ $listing->online ? __('listings.public.remote') : $address }}</dd></div>
                        @if ($listing->price !== null)<div><dt>{{ __('listings.public.salary') }}</dt><dd>@include('listings.public.partials.salary')</dd></div>@endif
                        @if ($closes)<div><dt>{{ __('listings.public.closes') }}</dt><dd><time datetime="{{ $closes->toIso8601String() }}">{{ $closes->timezone($tz)->locale($locale)->translatedFormat('j F Y') }}</time></dd></div>@endif
                    @endif
                    @if ($listing->contact_phone && $listing->isLive())
                        <div><dt>{{ __('listings.fields.contact_phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $listing->contact_phone) }}">{{ $listing->contact_phone }}</a></dd></div>
                    @endif
                    @if ($listing->published_at)
                        <div><dt>{{ __('listings.public.published') }}</dt><dd><time datetime="{{ $listing->published_at->toIso8601String() }}">{{ $listing->published_at->timezone($tz)->locale($locale)->translatedFormat('j F Y') }}</time> · L-{{ $listing->id }}</dd></div>
                    @endif
                </dl>
                <div class="nf-entry__actions">
                    @if ($type === 'job' && $listing->apply_url && $listing->isLive())
                        <a class="nf-button nf-button--primary nf-button--block" href="{{ $listing->apply_url }}" rel="nofollow ugc noopener" target="_blank">{{ __('listings.public.apply') }}<x-icon name="external-link" :size="18" /></a>
                    @elseif ($listing->isLive())
                        <a class="nf-button nf-button--primary nf-button--block" href="#contact">{{ __('listings.contact.send_'.$type) }}</a>
                    @endif
                    @if ($type === 'event' && $listing->isLive())
                        <a class="nf-button nf-button--outline nf-button--block" href="{{ $ics }}" download><x-icon name="calendar-event" :size="18" />{{ __('listings.public.add_to_calendar') }}</a>
                    @endif
                    @if ($map && ! $listing->online)
                        <a class="nf-button nf-button--outline nf-button--block" href="{{ $map }}" rel="noopener" target="_blank"><x-icon name="map-pin" :size="18" />{{ __('listings.public.map') }}</a>
                    @endif
                </div>
                @if ($listing->isLive())
                    <p class="nf-entry__report"><a href="{{ $report }}" rel="nofollow">{{ __('listings.public.report') }}</a></p>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.public>
