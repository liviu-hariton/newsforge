@php
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
    $v = static fn (string $field, mixed $value = null): mixed => old($field, $value);
    $major = static fn (?int $minor): ?string => $minor === null ? null : rtrim(rtrim(number_format($minor / 100, 2, '.', ''), '0'), '.');
    $time = static fn (?\Carbon\CarbonImmutable $t): ?string => $t?->timezone($tz)->format('Y-m-d\TH:i');
    $paid = $fee->isPositive() || $featuredFee->isPositive();
@endphp
<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    <p class="nf-auth__intro">{{ __('listings.form.intro.'.$type, ['days' => $duration]) }}@if ($listing->exists && $listing->status === 'published') {{ __('listings.form.edit_note') }}@endif</p>

    @if (! $reader->verified)
        <p class="nf-notice nf-notice--warn" role="status">{{ __('listings.form.verify_first') }}</p>
    @else
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="nf-lform" novalidate>
            @csrf @if ($listing->exists) @method('PUT') @endif

            <fieldset class="nf-lform__group">
                <legend>{{ __('listings.form.about.'.$type) }}</legend>
                <div class="nf-field"><label for="f-title">{{ __('listings.fields.title') }}</label><input id="f-title" name="title" type="text" required minlength="5" maxlength="160" value="{{ $v('title', $listing->title) }}" @error('title') aria-invalid="true" @enderror></div>
                @if ($categories !== [])
                    <div class="nf-field"><label for="f-category">{{ __('listings.fields.category_id') }}</label>
                        <select id="f-category" name="category_id"><option value="">—</option>@foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((int) $v('category_id', $listing->category_id) === $id)>{{ $name }}</option>@endforeach</select>
                    </div>
                @endif
                @if ($type === 'classified')
                    <div class="nf-lform__row">
                        <div class="nf-field"><label for="f-offer">{{ __('listings.fields.offer') }}</label><select id="f-offer" name="offer" required>@foreach (\App\Modules\Listings\Models\Listing::OFFERS as $o)<option value="{{ $o }}" @selected($v('offer', $listing->offer) === $o)>{{ __('listings.offers.'.$o) }}</option>@endforeach</select></div>
                        <div class="nf-field"><label for="f-seller">{{ __('listings.fields.seller') }}</label><select id="f-seller" name="seller" required>@foreach (\App\Modules\Listings\Models\Listing::SELLERS as $o)<option value="{{ $o }}" @selected($v('seller', $listing->seller) === $o)>{{ __('listings.sellers.'.$o) }}</option>@endforeach</select></div>
                    </div>
                @elseif ($type === 'job')
                    <div class="nf-lform__row">
                        <div class="nf-field"><label for="f-employer">{{ __('listings.fields.employer') }}</label><input id="f-employer" name="employer" type="text" required maxlength="200" autocomplete="organization" value="{{ $v('employer', $listing->employer) }}" @error('employer') aria-invalid="true" @enderror></div>
                        <div class="nf-field"><label for="f-employment">{{ __('listings.fields.employment') }}</label><select id="f-employment" name="employment" required>@foreach (\App\Modules\Listings\Models\Listing::EMPLOYMENT as $o)<option value="{{ $o }}" @selected($v('employment', $listing->employment) === $o)>{{ __('listings.employment.'.$o) }}</option>@endforeach</select></div>
                    </div>
                    <div class="nf-field"><label for="f-employer_url">{{ __('listings.fields.employer_url') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-employer_url" name="employer_url" type="url" maxlength="500" value="{{ $v('employer_url', $listing->employer_url) }}"></div>
                @endif
                <div class="nf-field"><label for="f-body">{{ __('listings.fields.body') }}</label><textarea id="f-body" name="body" rows="8" required minlength="20" maxlength="6000" aria-describedby="f-body-help" @error('body') aria-invalid="true" @enderror>{{ $v('body', $listing->body) }}</textarea><p class="nf-field__help" id="f-body-help">{{ __('listings.form.body_help.'.$type) }}</p></div>
            </fieldset>

            @if ($type === 'event')
                <fieldset class="nf-lform__group">
                    <legend>{{ __('listings.form.when') }}</legend>
                    <div class="nf-lform__row">
                        <div class="nf-field"><label for="f-starts">{{ __('listings.fields.starts_at') }}</label><input id="f-starts" name="starts_at" type="datetime-local" required value="{{ $v('starts_at', $time($listing->starts_at)) }}" @error('starts_at') aria-invalid="true" @enderror></div>
                        <div class="nf-field"><label for="f-ends">{{ __('listings.fields.ends_at') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-ends" name="ends_at" type="datetime-local" value="{{ $v('ends_at', $time($listing->ends_at)) }}" @error('ends_at') aria-invalid="true" @enderror></div>
                    </div>
                    <input type="hidden" name="all_day" value="0"><label class="nf-check"><input type="checkbox" name="all_day" value="1" @checked($v('all_day', $listing->all_day))> <span>{{ __('listings.fields.all_day') }}</span></label>
                    <div class="nf-lform__row">
                        <div class="nf-field"><label for="f-recurrence">{{ __('listings.fields.recurrence') }}</label><select id="f-recurrence" name="recurrence"><option value="">{{ __('listings.form.once') }}</option>@foreach (\App\Modules\Listings\Models\Listing::RECURRENCES as $r)<option value="{{ $r }}" @selected($v('recurrence', $listing->recurrence) === $r)>{{ __('listings.public.repeats.'.$r) }}</option>@endforeach</select></div>
                        <div class="nf-field"><label for="f-until">{{ __('listings.fields.recurrence_until') }}</label><input id="f-until" name="recurrence_until" type="date" value="{{ $v('recurrence_until', $listing->recurrence_until?->toDateString()) }}" @error('recurrence_until') aria-invalid="true" @enderror></div>
                    </div>
                </fieldset>
            @endif

            <fieldset class="nf-lform__group">
                <legend>{{ __('listings.form.where') }}</legend>
                @if ($type !== 'classified')
                    <input type="hidden" name="online" value="0"><label class="nf-check"><input type="checkbox" name="online" value="1" @checked($v('online', $listing->online))> <span>{{ __('listings.form.online.'.$type) }}</span></label>
                @endif
                @if ($type === 'event')
                    <div class="nf-field"><label for="f-venue">{{ __('listings.fields.venue') }}</label><input id="f-venue" name="venue" type="text" maxlength="200" value="{{ $v('venue', $listing->venue) }}"></div>
                    <div class="nf-field"><label for="f-online_url">{{ __('listings.fields.online_url') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-online_url" name="online_url" type="url" maxlength="500" value="{{ $v('online_url', $listing->online_url) }}"></div>
                @endif
                @if ($type !== 'classified')
                    <div class="nf-field"><label for="f-street">{{ __('listings.fields.street') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-street" name="street" type="text" maxlength="200" autocomplete="street-address" value="{{ $v('street', $listing->street) }}"></div>
                @endif
                <div class="nf-lform__row">
                    <div class="nf-field"><label for="f-locality">{{ __('listings.fields.locality') }}</label><input id="f-locality" name="locality" type="text" maxlength="120" autocomplete="address-level2" value="{{ $v('locality', $listing->locality) }}" @error('locality') aria-invalid="true" @enderror></div>
                    <div class="nf-field"><label for="f-region">{{ __('listings.fields.region') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-region" name="region" type="text" maxlength="120" autocomplete="address-level1" value="{{ $v('region', $listing->region) }}"></div>
                </div>
                <input type="hidden" name="country" value="{{ $v('country', $listing->country ?? 'RO') }}">
            </fieldset>

            <fieldset class="nf-lform__group">
                <legend>{{ __('listings.form.money.'.$type) }}</legend>
                @if ($type === 'event')
                    <input type="hidden" name="free" value="0"><label class="nf-check"><input type="checkbox" name="free" value="1" @checked($v('free', $listing->price === 0))> <span>{{ __('listings.fields.free') }}</span></label>
                    <div class="nf-lform__row">
                        <div class="nf-field"><label for="f-price">{{ __('listings.fields.ticket_price') }} ({{ config('newsforge.currency') }}) <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-price" name="price" type="number" min="0" step="0.01" inputmode="decimal" value="{{ $v('price', $listing->price ? $major($listing->price) : null) }}"></div>
                        <div class="nf-field"><label for="f-ticket">{{ __('listings.fields.ticket_url') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-ticket" name="ticket_url" type="url" maxlength="500" value="{{ $v('ticket_url', $listing->ticket_url) }}"></div>
                    </div>
                    <div class="nf-lform__row">
                        <div class="nf-field"><label for="f-organiser">{{ __('listings.fields.organiser') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-organiser" name="organiser" type="text" maxlength="200" value="{{ $v('organiser', $listing->organiser) }}"></div>
                        <div class="nf-field"><label for="f-organiser_url">{{ __('listings.fields.organiser_url') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-organiser_url" name="organiser_url" type="url" maxlength="500" value="{{ $v('organiser_url', $listing->organiser_url) }}"></div>
                    </div>
                @elseif ($type === 'classified')
                    <div class="nf-field"><label for="f-price">{{ __('listings.fields.price') }} ({{ config('newsforge.currency') }}) <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-price" name="price" type="number" min="0" step="0.01" inputmode="decimal" value="{{ $v('price', $major($listing->price)) }}" aria-describedby="f-price-help"><p class="nf-field__help" id="f-price-help">{{ __('listings.form.price_help') }}</p></div>
                    <input type="hidden" name="negotiable" value="0"><label class="nf-check"><input type="checkbox" name="negotiable" value="1" @checked($v('negotiable', $listing->negotiable))> <span>{{ __('listings.fields.negotiable') }}</span></label>
                @else
                    <div class="nf-lform__row nf-lform__row--three">
                        <div class="nf-field"><label for="f-price">{{ __('listings.fields.price') }} ({{ config('newsforge.currency') }})</label><input id="f-price" name="price" type="number" min="0" step="0.01" inputmode="decimal" value="{{ $v('price', $major($listing->price)) }}"></div>
                        <div class="nf-field"><label for="f-price_max">{{ __('listings.fields.price_max') }}</label><input id="f-price_max" name="price_max" type="number" min="0" step="0.01" inputmode="decimal" value="{{ $v('price_max', $major($listing->price_max)) }}"></div>
                        <div class="nf-field"><label for="f-unit">{{ __('listings.fields.price_unit') }}</label><select id="f-unit" name="price_unit">@foreach (\App\Modules\Listings\Models\Listing::SALARY_UNITS as $u)<option value="{{ $u }}" @selected($v('price_unit', $listing->price_unit ?? 'month') === $u)>{{ __('listings.salary_units.'.$u) }}</option>@endforeach</select></div>
                    </div>
                    <p class="nf-field__help">{{ __('listings.form.salary_help') }}</p>
                    <div class="nf-lform__row">
                        <div class="nf-field"><label for="f-deadline">{{ __('listings.fields.deadline') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-deadline" name="deadline" type="date" value="{{ $v('deadline', $listing->deadline?->toDateString()) }}" @error('deadline') aria-invalid="true" @enderror></div>
                        <div class="nf-field"><label for="f-apply">{{ __('listings.fields.apply_url') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-apply" name="apply_url" type="url" maxlength="500" value="{{ $v('apply_url', $listing->apply_url) }}" aria-describedby="f-apply-help"><p class="nf-field__help" id="f-apply-help">{{ __('listings.form.apply_help') }}</p></div>
                    </div>
                @endif
            </fieldset>

            <fieldset class="nf-lform__group">
                <legend>{{ trans_choice('listings.form.photos.'.$type, $maxPhotos, ['count' => $maxPhotos]) }}</legend>
                @if ($photos !== [])
                    <ul class="nf-lform__photos">
                        @foreach ($photos as $photo)
                            <li>@if ($photo['thumb'])<img src="{{ $photo['thumb'] }}" alt="" width="96" height="96">@endif<label class="nf-check"><input type="checkbox" name="remove_photos[]" value="{{ $photo['id'] }}"> <span>{{ __('listings.form.remove_photo') }}</span></label></li>
                        @endforeach
                    </ul>
                @endif
                <div class="nf-field"><label for="f-photos">{{ __('listings.fields.photos') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" @if ($maxPhotos > 1) multiple @endif aria-describedby="f-photos-help"><p class="nf-field__help" id="f-photos-help">{{ __('listings.form.photos_help') }}</p></div>
            </fieldset>

            <fieldset class="nf-lform__group">
                <legend>{{ __('listings.form.contact') }}</legend>
                <p class="nf-field__help">{{ __('listings.form.contact_help.'.$type) }}</p>
                <div class="nf-lform__row">
                    <div class="nf-field"><label for="f-cname">{{ __('listings.fields.contact_name') }}</label><input id="f-cname" name="contact_name" type="text" required maxlength="120" autocomplete="name" value="{{ $v('contact_name', $listing->contact_name) }}"></div>
                    <div class="nf-field"><label for="f-cemail">{{ __('listings.fields.contact_email') }}</label><input id="f-cemail" name="contact_email" type="email" required maxlength="190" autocomplete="email" value="{{ $v('contact_email', $listing->contact_email) }}" @error('contact_email') aria-invalid="true" @enderror></div>
                </div>
                <div class="nf-field"><label for="f-cphone">{{ __('listings.fields.contact_phone') }} <span class="nf-field__optional">{{ __('listings.form.optional') }}</span></label><input id="f-cphone" name="contact_phone" type="tel" maxlength="40" autocomplete="tel" value="{{ $v('contact_phone', $listing->contact_phone) }}" aria-describedby="f-cphone-help"><p class="nf-field__help" id="f-cphone-help">{{ __('listings.form.phone_help') }}</p></div>
            </fieldset>

            @if (! $listing->exists && $paid)
                <fieldset class="nf-lform__group">
                    <legend>{{ __('listings.form.price_title') }}</legend>
                    @if ($fee->isPositive())<p>{{ __('listings.form.fee', ['amount' => MoneyFormat::format($fee, $locale), 'days' => $duration]) }}</p>@endif
                    @if ($featuredFee->isPositive())
                        <input type="hidden" name="featured" value="0"><label class="nf-check"><input type="checkbox" name="featured" value="1" @checked(old('featured'))> <span>{{ __('listings.form.featured', ['amount' => MoneyFormat::format($featuredFee, $locale), 'days' => $featuredDays]) }}</span></label>
                    @endif
                    <p class="nf-field__help">{{ __('listings.form.pay_after') }}</p>
                    <details class="nf-billing" @if (old('billing.company')) open @endif>
                        <summary>{{ __('membership.join.company_invoice') }}</summary>
                        <div class="nf-billing__fields">
                            @foreach (['company' => 'organization', 'tax_id' => 'off', 'registration' => 'off', 'street' => 'street-address', 'locality' => 'address-level2', 'county' => 'address-level1'] as $field => $autocomplete)
                                <div class="nf-field"><label for="billing-{{ $field }}">{{ __('membership.join.billing.'.$field) }}</label><input id="billing-{{ $field }}" name="billing[{{ $field }}]" type="text" maxlength="200" autocomplete="{{ $autocomplete }}" value="{{ old('billing.'.$field) }}" @error('billing.'.$field) aria-invalid="true" @enderror></div>
                            @endforeach
                        </div>
                    </details>
                </fieldset>
            @endif

            <label class="nf-check"><input type="checkbox" name="rules" value="1" required @checked(old('rules'))> <span>{{ __('listings.form.rules') }}</span></label>
            <div class="nf-tips__trap" aria-hidden="true"><label for="f-website">Website</label><input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            <div class="nf-lform__submit">
                <button type="submit" class="nf-button nf-button--primary">{{ __($listing->exists ? 'listings.form.save' : 'listings.form.send') }}</button>
                <a href="{{ $back }}">{{ __('listings.form.cancel') }}</a>
            </div>
        </form>
    @endif
</x-audience.account>
