{{-- The plans open to this author. The only one there is needs no choosing, so it is just stated. --}}
@php
    use App\Support\MoneyFormat;
    $open = array_values(array_filter($offers, static fn (\App\Modules\Listings\Data\ListingOffer $offer): bool => ! $offer->full));
    $suggested = array_values(array_filter($open, static fn (\App\Modules\Listings\Data\ListingOffer $offer): bool => $offer->suggested));
    $chosen = (int) old('plan', ($suggested[0] ?? $open[0] ?? null)?->id);
@endphp
<fieldset class="nf-plans">
    <legend>{{ __(count($offers) > 1 ? 'listings.form.plan_title' : 'listings.form.plan_only') }}</legend>
    @foreach ($offers as $offer)
        <label @class(['nf-plan', 'nf-plan--off' => $offer->full])>
            <span class="nf-plan__head">
                <input type="radio" name="plan" value="{{ $offer->id }}" @if ($offer->isPaid()) data-paid @endif @checked($offer->id === $chosen && ! $offer->full) @disabled($offer->full) required>
                <span class="nf-plan__name">{{ $offer->name }}</span>
            </span>
            <span class="nf-plan__price">{{ MoneyFormat::format($offer->price, $locale) }}@if ($offer->regularPrice)<span> {{ __('listings.plan.members_pay', ['amount' => MoneyFormat::format($offer->regularPrice, $locale)]) }}</span>@endif</span>
            @if ($offer->description)<span class="nf-plan__description">{{ $offer->description }}</span>@endif
            <span class="nf-benefits">
                <span>{{ $offer->terms->days === null ? __('listings.plan.until_event') : trans_choice('listings.plan.days', $offer->terms->days, ['count' => $offer->terms->days]) }}</span>
                @if ($type === 'classified')<span>{{ trans_choice('listings.plan.photos', $offer->terms->photos, ['count' => $offer->terms->photos]) }}</span>@endif
                @if ($offer->terms->featuredDays > 0)<span>{{ trans_choice('listings.plan.featured', $offer->terms->featuredDays, ['count' => $offer->terms->featuredDays]) }}</span>@endif
                @if ($offer->maxActive !== null)<span>{{ trans_choice('listings.plan.max_active', $offer->maxActive, ['count' => $offer->maxActive]) }}</span>@endif
            </span>
            @if ($offer->full)<span class="nf-plan__description">{{ __('listings.plan.full') }}</span>@endif
        </label>
    @endforeach
</fieldset>
