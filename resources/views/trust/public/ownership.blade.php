@php
    $intl = $locale === 'ro' ? 'ro_RO' : 'en_GB';
    $money = static fn (array $totals): string => $totals === [] ? '' : implode(' + ', array_map(static fn (string $currency, int $amount): string => Brick\Money\Money::ofMinor($amount, $currency)->formatToLocale($intl), array_keys($totals), $totals));
    $country = static fn (?string $code): ?string => $code ? Locale::getDisplayRegion('-'.$code, $locale) : null;
    $tz = config('app.timezone');
@endphp
<section class="nf-disclosure" aria-labelledby="disclosure-heading">
    <h2 id="disclosure-heading">{{ __('trust.public.heading') }}</h2>

    <dl class="nf-disclosure__publisher">
        <dt>{{ __('trust.public.publisher') }}</dt>
        <dd>
            {{ $identity->legalName ?? $identity->name }}@if ($identity->address), {{ $identity->address }}@endif
            @if ($identity->email)<br><a href="mailto:{{ $identity->email }}">{{ $identity->email }}</a>@endif
            @if ($identity->phone) · {{ $identity->phone }}@endif
        </dd>
        @if ($disclosure->registrationNumber)<dt>{{ __('trust.public.registration') }}</dt><dd>{{ $disclosure->registrationNumber }}</dd>@endif
        @if ($disclosure->taxId)<dt>{{ __('trust.public.tax_id') }}</dt><dd>{{ $disclosure->taxId }}</dd>@endif
    </dl>
    @if ($disclosure->registryUrl)<p><a href="{{ $disclosure->registryUrl }}" rel="noopener">{{ __('trust.public.registry') }}</a></p>@endif

    @foreach (['direct' => $disclosure->direct, 'indirect' => $disclosure->indirect, 'beneficial' => $disclosure->beneficial] as $kind => $owners)
        @if ($owners !== [])
            <h3>{{ __('trust.ownership.kinds.'.$kind) }}</h3>
            <ul class="nf-disclosure__owners">
                @foreach ($owners as $owner)
                    <li>
                        <span class="nf-disclosure__name">{{ $owner->name }}</span>
                        @if ($owner->share !== null)<span class="nf-disclosure__share">{{ __('trust.public.share', ['share' => rtrim(rtrim(number_format($owner->share, 2, $locale === 'ro' ? ',' : '.', ''), '0'), ',.')]) }}</span>@endif
                        @php($details = array_filter([$kind !== 'beneficial' ? __('trust.ownership.entities.'.$owner->entity) : null, $country($owner->country), $owner->through ? __('trust.public.through', ['company' => $owner->through]) : null, $owner->note]))
                        @if ($details !== [])<span class="nf-disclosure__details">{{ implode(' · ', $details) }}</span>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    @endforeach

    @if ($disclosure->funding !== [])
        <h3>{{ __('trust.public.funding') }}</h3>
        <div class="nf-disclosure__table">
            <table>
                <thead><tr><th scope="col">{{ __('trust.public.year') }}</th><th scope="col">{{ __('trust.public.state') }}</th><th scope="col">{{ __('trust.public.third') }}</th></tr></thead>
                <tbody>
                    @foreach ($disclosure->funding as $year)
                        @php($state = App\Modules\Trust\Data\FundingYear::totals($year->stateAdvertising))
                        @php($third = App\Modules\Trust\Data\FundingYear::totals($year->thirdCountry))
                        <tr>
                            <th scope="row">{{ $year->year }}</th>
                            <td>{{ $state === [] || array_sum($state) === 0 ? __('trust.public.none') : $money($state) }}@foreach ($year->stateAdvertising as $entry)@if ($entry->payer && $entry->amount > 0)<br><span class="nf-disclosure__payer">{{ $entry->payer }}: {{ $money([$entry->currency => $entry->amount]) }}</span>@endif @endforeach</td>
                            <td>{{ $third === [] || array_sum($third) === 0 ? __('trust.public.none') : $money($third) }}@foreach ($year->thirdCountry as $entry)@if ($entry->payer && $entry->amount > 0)<br><span class="nf-disclosure__payer">{{ $entry->payer }}: {{ $money([$entry->currency => $entry->amount]) }}</span>@endif @endforeach</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <p class="nf-disclosure__meta">
        @if ($disclosure->reviewedOn){{ __('trust.public.reviewed', ['date' => $disclosure->reviewedOn->locale($locale)->translatedFormat('j F Y')]) }}@elseif ($disclosure->updatedAt){{ __('trust.public.updated', ['date' => $disclosure->updatedAt->timezone($tz)->locale($locale)->translatedFormat('j F Y')]) }}@endif
        {{ __('trust.public.legal') }}
    </p>
</section>
