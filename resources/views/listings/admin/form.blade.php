@php
    use App\Modules\Listings\Models\Listing;
    use App\Support\MoneyFormat;
    $tz = config('app.timezone');
    $editing = $listing->exists;
    $heading = $editing ? $listing->title : __('listings.admin.new_type.'.$type);
    $major = static fn (?int $minor): ?string => $minor === null ? null : rtrim(rtrim(number_format($minor / 100, 2, '.', ''), '0'), '.');
    $time = static fn (?\Carbon\CarbonImmutable $t): ?string => $t?->timezone($tz)->format('Y-m-d\TH:i');
    $currency = config('newsforge.currency');
    $tone = ['published' => 'success', 'pending' => 'pending', 'awaiting_payment' => 'warning', 'rejected' => 'danger', 'removed' => 'danger', 'expired' => 'neutral', 'withdrawn' => 'neutral'];
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('listings.admin.title') => route('admin.listings.index'), $heading]" /></x-slot:breadcrumbs>
    @if ($editing && $publicUrl)
        <x-slot:actions><a href="{{ $publicUrl }}" class="btn" target="_blank" rel="noopener"><x-icon name="external-link" class="me-1" />{{ __('listings.admin.view') }}</a></x-slot:actions>
    @endif
    <x-flash />
    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <form method="POST" action="{{ $editing ? route('admin.listings.update', $listing) : route('admin.listings.store', $type) }}" enctype="multipart/form-data" id="listing-form" novalidate>
                @csrf @if ($editing) @method('PUT') @endif
                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('listings.form.about.'.$type) }}</h2></div>
                    <div class="card-body">
                        <x-form.field name="title" :label="__('listings.fields.title')" :value="$listing->title" maxlength="160" required />
                        <div class="row">
                            <div class="col-md-6">
                                <x-form.field name="category_id" type="select" :label="__('listings.fields.category_id')">
                                    <option value="">—</option>
                                    @foreach ($categories as $id => $name)<option value="{{ $id }}" @selected((int) old('category_id', $listing->category_id) === $id)>{{ $name }}</option>@endforeach
                                </x-form.field>
                            </div>
                            <div class="col-md-6">
                                <x-form.field name="locale" type="select" :label="__('listings.admin.edition')">
                                    @foreach (config('newsforge.editions.locales') as $code)<option value="{{ $code }}" @selected(old('locale', $listing->locale) === $code)>{{ strtoupper($code) }}</option>@endforeach
                                </x-form.field>
                            </div>
                            @if ($type === 'classified')
                                <div class="col-md-6"><x-form.field name="offer" type="select" :label="__('listings.fields.offer')" required>@foreach (Listing::OFFERS as $o)<option value="{{ $o }}" @selected(old('offer', $listing->offer) === $o)>{{ __('listings.offers.'.$o) }}</option>@endforeach</x-form.field></div>
                                <div class="col-md-6"><x-form.field name="seller" type="select" :label="__('listings.fields.seller')" required>@foreach (Listing::SELLERS as $o)<option value="{{ $o }}" @selected(old('seller', $listing->seller) === $o)>{{ __('listings.sellers.'.$o) }}</option>@endforeach</x-form.field></div>
                            @elseif ($type === 'job')
                                <div class="col-md-6"><x-form.field name="employer" :label="__('listings.fields.employer')" :value="$listing->employer" maxlength="200" required /></div>
                                <div class="col-md-6"><x-form.field name="employment" type="select" :label="__('listings.fields.employment')" required>@foreach (Listing::EMPLOYMENT as $o)<option value="{{ $o }}" @selected(old('employment', $listing->employment) === $o)>{{ __('listings.employment.'.$o) }}</option>@endforeach</x-form.field></div>
                                <div class="col-12"><x-form.field name="employer_url" type="url" :label="__('listings.fields.employer_url')" :value="$listing->employer_url" maxlength="500" /></div>
                            @endif
                        </div>
                        <x-form.field name="body" type="textarea" rows="8" :label="__('listings.fields.body')" :value="$listing->body" :help="__('listings.form.body_help.'.$type)" required />
                    </div>
                </section>

                @if ($type === 'event')
                    <section class="card mb-3">
                        <div class="card-header"><h2 class="card-title">{{ __('listings.form.when') }}</h2></div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6"><x-form.field name="starts_at" type="datetime-local" :label="__('listings.fields.starts_at')" :value="$time($listing->starts_at)" required /></div>
                                <div class="col-md-6"><x-form.field name="ends_at" type="datetime-local" :label="__('listings.fields.ends_at')" :value="$time($listing->ends_at)" /></div>
                                <div class="col-12"><x-form.switch name="all_day" :label="__('listings.fields.all_day')" :checked="$listing->all_day" /></div>
                                <div class="col-md-6"><x-form.field name="recurrence" type="select" :label="__('listings.fields.recurrence')"><option value="">{{ __('listings.form.once') }}</option>@foreach (Listing::RECURRENCES as $r)<option value="{{ $r }}" @selected(old('recurrence', $listing->recurrence) === $r)>{{ __('listings.public.repeats.'.$r) }}</option>@endforeach</x-form.field></div>
                                <div class="col-md-6"><x-form.field name="recurrence_until" type="date" :label="__('listings.fields.recurrence_until')" :value="$listing->recurrence_until?->toDateString()" /></div>
                                <div class="col-md-6"><x-form.field name="organiser" :label="__('listings.fields.organiser')" :value="$listing->organiser" maxlength="200" /></div>
                                <div class="col-md-6"><x-form.field name="organiser_url" type="url" :label="__('listings.fields.organiser_url')" :value="$listing->organiser_url" maxlength="500" /></div>
                            </div>
                        </div>
                    </section>
                @endif

                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('listings.form.where') }}</h2></div>
                    <div class="card-body">
                        <div class="row">
                            @if ($type !== 'classified')<div class="col-12"><x-form.switch name="online" :label="__('listings.form.online.'.$type)" :checked="$listing->online" /></div>@endif
                            @if ($type === 'event')
                                <div class="col-md-6"><x-form.field name="venue" :label="__('listings.fields.venue')" :value="$listing->venue" maxlength="200" /></div>
                                <div class="col-md-6"><x-form.field name="online_url" type="url" :label="__('listings.fields.online_url')" :value="$listing->online_url" maxlength="500" /></div>
                            @endif
                            <div class="col-12"><x-form.field name="street" :label="__('listings.fields.street')" :value="$listing->street" maxlength="200" /></div>
                            <div class="col-md-5"><x-form.field name="locality" :label="__('listings.fields.locality')" :value="$listing->locality" maxlength="120" :required="$type === 'classified'" /></div>
                            <div class="col-md-5"><x-form.field name="region" :label="__('listings.fields.region')" :value="$listing->region" maxlength="120" /></div>
                            <div class="col-md-2"><x-form.field name="country" :label="__('listings.fields.country')" :value="$listing->country" maxlength="2" /></div>
                            <div class="col-md-6"><x-form.field name="latitude" :label="__('listings.fields.latitude')" :value="$listing->latitude" inputmode="decimal" :help="__('listings.admin.geo_help')" /></div>
                            <div class="col-md-6"><x-form.field name="longitude" :label="__('listings.fields.longitude')" :value="$listing->longitude" inputmode="decimal" /></div>
                        </div>
                    </div>
                </section>

                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('listings.form.money.'.$type) }}</h2></div>
                    <div class="card-body">
                        <div class="row">
                            @if ($type === 'event')
                                <div class="col-12"><x-form.switch name="free" :label="__('listings.fields.free')" :checked="$listing->price === 0" /></div>
                                <div class="col-md-6"><x-form.field name="price" type="number" step="0.01" min="0" :label="__('listings.fields.ticket_price')" :value="$listing->price ? $major($listing->price) : null" :suffix="$currency" /></div>
                                <div class="col-md-6"><x-form.field name="ticket_url" type="url" :label="__('listings.fields.ticket_url')" :value="$listing->ticket_url" maxlength="500" /></div>
                            @elseif ($type === 'classified')
                                <div class="col-md-6"><x-form.field name="price" type="number" step="0.01" min="0" :label="__('listings.fields.price')" :value="$major($listing->price)" :suffix="$currency" /></div>
                                <div class="col-md-6 pt-md-4"><x-form.switch name="negotiable" :label="__('listings.fields.negotiable')" :checked="$listing->negotiable" /></div>
                            @else
                                <div class="col-md-4"><x-form.field name="price" type="number" step="0.01" min="0" :label="__('listings.fields.price')" :value="$major($listing->price)" :suffix="$currency" /></div>
                                <div class="col-md-4"><x-form.field name="price_max" type="number" step="0.01" min="0" :label="__('listings.fields.price_max')" :value="$major($listing->price_max)" :suffix="$currency" /></div>
                                <div class="col-md-4"><x-form.field name="price_unit" type="select" :label="__('listings.fields.price_unit')">@foreach (Listing::SALARY_UNITS as $u)<option value="{{ $u }}" @selected(old('price_unit', $listing->price_unit ?? 'month') === $u)>{{ __('listings.salary_units.'.$u) }}</option>@endforeach</x-form.field></div>
                                <div class="col-md-6"><x-form.field name="deadline" type="date" :label="__('listings.fields.deadline')" :value="$listing->deadline?->toDateString()" /></div>
                                <div class="col-md-6"><x-form.field name="apply_url" type="url" :label="__('listings.fields.apply_url')" :value="$listing->apply_url" maxlength="500" :help="__('listings.form.apply_help')" /></div>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ trans_choice('listings.form.photos.'.$type, $maxPhotos, ['count' => $maxPhotos]) }}</h2></div>
                    <div class="card-body">
                        @if ($photos !== [])
                            <div class="d-flex flex-wrap gap-3 mb-3">
                                @foreach ($photos as $photo)
                                    <div>
                                        @if ($photo['thumb'])<img src="{{ $photo['thumb'] }}" alt="" width="96" height="96" class="rounded d-block mb-1">@endif
                                        <x-form.checkbox name="remove_photos[]" :value="$photo['id']" :label="__('listings.form.remove_photo')" flush />
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <x-form.field name="photos[]" type="file" :label="__('listings.fields.photos')" accept="image/jpeg,image/png,image/webp" :multiple="$maxPhotos > 1" :help="__('listings.form.photos_help')" />
                    </div>
                </section>

                <section class="card mb-3">
                    <div class="card-header"><h2 class="card-title">{{ __('listings.form.contact') }}</h2></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6"><x-form.field name="contact_name" :label="__('listings.fields.contact_name')" :value="$listing->contact_name" maxlength="120" required /></div>
                            <div class="col-md-6"><x-form.field name="contact_email" type="email" :label="__('listings.fields.contact_email')" :value="$listing->contact_email" maxlength="190" required :help="__('listings.admin.email_hidden')" /></div>
                            <div class="col-md-6"><x-form.field name="contact_phone" type="tel" :label="__('listings.fields.contact_phone')" :value="$listing->contact_phone" maxlength="40" :help="__('listings.form.phone_help')" /></div>
                            @unless ($editing)<div class="col-md-6"><x-form.field name="featured_days" type="number" min="0" max="90" :label="__('listings.admin.featured_days')" value="0" :help="__('listings.admin.featured_days_help')" /></div>@endunless
                        </div>
                    </div>
                </section>
            </form>
        </div>

        <div class="col-12 col-xl-4">
            <div class="nf-sticky-actions d-grid gap-3">
                <button type="submit" form="listing-form" class="btn btn-primary w-100">{{ $editing ? __('listings.admin.save') : __('listings.admin.publish') }}</button>

                @if ($editing)
                    <section class="card" aria-labelledby="mod-title">
                        <div class="card-header"><h2 class="card-title" id="mod-title">{{ __('listings.admin.moderation') }}</h2></div>
                        <div class="card-body">
                            <dl class="row small mb-3">
                                <dt class="col-5">{{ __('listings.admin.state') }}</dt><dd class="col-7"><x-status-badge :tone="$tone[$listing->status] ?? 'neutral'">{{ __('listings.statuses.'.$listing->status) }}</x-status-badge></dd>
                                <dt class="col-5">{{ __('listings.admin.author') }}</dt><dd class="col-7">@if ($reader){{ $reader->name }}<br><span class="text-secondary">{{ $reader->email }}</span>@elseif ($listing->isGuest()){{ $listing->contact_name }}<br><span class="text-secondary">{{ $listing->author_email }}<br>{{ __('listings.admin.no_account') }}</span>@else{{ __('listings.admin.newsroom') }}@endif</dd>
                                @if ($listing->plan)<dt class="col-5">{{ __('listings.admin.plan') }}</dt><dd class="col-7">{{ $listing->plan->nameIn(app()->getLocale()) }}</dd>@endif
                                @foreach ($listing->orders as $order)
                                    <dt class="col-5">{{ __($order->renewal ? 'listings.admin.renewal_order' : 'listings.admin.order') }}</dt>
                                    <dd class="col-7">{{ $order->plan_name }}, {{ MoneyFormat::format($order->money()) }}<br><span class="text-secondary">{{ $order->number() }} · {{ match (true) { $order->paid_at !== null => __('listings.admin.paid_on', ['date' => $order->paid_at->timezone($tz)->translatedFormat('j M Y')]), $order->cancelled_at !== null => __('listings.admin.order_cancelled'), default => __('listings.admin.unpaid') } }}</span></dd>
                                @endforeach
                                @if ($listing->published_at)<dt class="col-5">{{ __('listings.public.published') }}</dt><dd class="col-7 nf-num">{{ $listing->published_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</dd>@endif
                                @if ($listing->expires_at)<dt class="col-5">{{ __('listings.admin.until') }}</dt><dd class="col-7 nf-num">{{ $listing->expires_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</dd>@endif
                                @if ($listing->isFeatured())<dt class="col-5">{{ __('listings.public.featured') }}</dt><dd class="col-7 nf-num">{{ __('listings.admin.featured_until', ['date' => $listing->featured_until?->timezone($tz)->translatedFormat('j M Y')]) }}</dd>@endif
                            </dl>

                            @if ($canModerate)
                                <div class="d-grid gap-2">
                                    @if ($listing->status === 'pending')
                                        <form method="POST" action="{{ route('admin.listings.approve', $listing) }}">@csrf<button type="submit" class="btn btn-success w-100">{{ $listing->unpaidPosting() ? __('listings.admin.approve_pay') : __('listings.admin.approve') }}</button></form>
                                    @endif
                                    @if (in_array($listing->status, ['removed', 'rejected'], true))
                                        <form method="POST" action="{{ route('admin.listings.restore', $listing) }}">@csrf<button type="submit" class="btn w-100">{{ __('listings.admin.restore') }}</button></form>
                                    @endif
                                    @if (in_array($listing->status, ['pending', 'awaiting_payment', 'published'], true))
                                        @php($action = $listing->isLive() ? 'remove' : 'reject')
                                        <details>
                                            <summary class="btn btn-ghost-danger w-100">{{ __('listings.admin.'.$action) }}</summary>
                                            <form method="POST" action="{{ route('admin.listings.'.$action, $listing) }}" class="mt-2 d-grid gap-2">
                                                @csrf
                                                <label class="form-label mb-0" for="ground">{{ __('listings.admin.ground') }}</label>
                                                <select id="ground" name="ground" class="form-select"><option value="terms">{{ __('listings.grounds.terms') }}</option><option value="illegal">{{ __('listings.grounds.illegal') }}</option></select>
                                                <label class="form-label mb-0" for="category">{{ __('listings.admin.reason') }}</label>
                                                <select id="category" name="category" class="form-select">@foreach ($categoriesOfDecision as $category)<option value="{{ $category }}">{{ __('listings.categories.'.$category) }}</option>@endforeach</select>
                                                <label class="form-label mb-0" for="note">{{ __('listings.admin.explanation') }}</label>
                                                <textarea id="note" name="note" rows="3" class="form-control" placeholder="{{ __('listings.admin.explanation_help') }}"></textarea>
                                                <button type="submit" class="btn btn-danger">{{ __('listings.admin.'.$action.'_and_tell') }}</button>
                                            </form>
                                        </details>
                                    @endif
                                    @if ($listing->isLive())
                                        <form method="POST" action="{{ route('admin.listings.feature', $listing) }}" class="d-flex gap-2 align-items-end">
                                            @csrf
                                            <div class="flex-grow-1"><label class="form-label" for="feature-days">{{ __('listings.admin.feature_for') }}</label><input id="feature-days" name="days" type="number" min="0" max="90" value="{{ $listing->isFeatured() ? 0 : 7 }}" class="form-control"></div>
                                            <button type="submit" class="btn">{{ $listing->isFeatured() ? __('listings.admin.change') : __('listings.admin.feature') }}</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </section>

                    @if ($listing->decisions->isNotEmpty() || $reports->isNotEmpty())
                        <section class="card" aria-labelledby="log-title">
                            <div class="card-header"><h2 class="card-title" id="log-title">{{ __('listings.admin.log') }}</h2></div>
                            <ul class="list-group list-group-flush small">
                                @foreach ($reports as $report)
                                    <li class="list-group-item">{{ __('listings.admin.report_line', ['id' => $report->id, 'category' => __('listings.categories.'.$report->category)]) }} · {{ __('listings.admin.report_statuses.'.$report->status) }}<div class="text-secondary">{{ $report->created_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</div></li>
                                @endforeach
                                @foreach ($listing->decisions as $decision)
                                    <li class="list-group-item">{{ __('listings.admin.actions.'.$decision->action) }}@if ($decision->category) · {{ __('listings.categories.'.$decision->category) }}@endif @if ($decision->notified_at) · {{ __('listings.admin.told') }}@endif<div class="text-secondary">#{{ $decision->id }} · {{ $decision->created_at->timezone($tz)->translatedFormat('j M Y, H:i') }}</div></li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>
