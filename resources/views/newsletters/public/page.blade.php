<x-layouts.public :title="__('newsletters.public.title')" :description="__('newsletters.public.intro')" :canonical="$canonical">
    <div class="nf-container nf-listing nf-newsletters">
        <h1 class="nf-listing__title">{{ __('newsletters.public.title') }}</h1>
        <p class="nf-newsletters__intro">{{ __('newsletters.public.intro') }}</p>

        @if (session('newsletter_status'))<p class="nf-notice nf-notice--ok" role="status">{{ session('newsletter_status') }}</p>@endif
        @if ($errors->any())
            <div class="nf-notice nf-notice--error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @if ($lists->isEmpty())
            <p class="nf-account__empty">{{ __('newsletters.public.none') }}</p>
        @else
            <form method="POST" action="{{ $action }}" class="nf-newsletters__form" novalidate>
                @csrf
                <fieldset class="nf-newsletters__lists">
                    <legend class="visually-hidden">{{ __('newsletters.public.lists') }}</legend>
                    @foreach ($lists as $list)
                        @php($on = in_array($list->id, $subscribed, true))
                        <label class="nf-newsletter">
                            <input type="checkbox" name="lists[]" value="{{ $list->id }}" @checked($on || in_array((string) $list->id, (array) old('lists', []), true) || $lists->count() === 1) @disabled($on)>
                            <span class="nf-newsletter__body">
                                <span class="nf-newsletter__name">{{ $list->name }}</span>
                                @if ($list->cadence)<span class="nf-newsletter__cadence">{{ $list->cadence }}</span>@endif
                                @if ($list->description)<span class="nf-newsletter__text">{{ $list->description }}</span>@endif
                                @if ($on)<span class="nf-newsletter__state"><x-icon name="check" :size="16" />{{ __('newsletters.public.already') }}</span>@endif
                            </span>
                        </label>
                    @endforeach
                </fieldset>
                <div class="nf-newsletters__signup">
                    <div class="nf-field">
                        <label for="nl-email">{{ __('newsletters.public.email') }}</label>
                        <input id="nl-email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email', $reader?->email) }}" @error('email') aria-invalid="true" @enderror>
                    </div>
                    <label class="nf-check">
                        <input type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" @enderror>
                        <span>{{ __('newsletters.public.consent') }}@if ($privacy) <a href="{{ $privacy }}">{{ __('newsletters.public.privacy') }}</a>@endif</span>
                    </label>
                    <div class="nf-tips__trap" aria-hidden="true"><label for="nl-website">Website</label><input id="nl-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
                    <button type="submit" class="nf-button nf-button--primary">{{ __('newsletters.public.subscribe') }}</button>
                    <p class="nf-auth__note">{{ __('newsletters.public.double_opt_in') }}</p>
                </div>
            </form>
        @endif
    </div>
</x-layouts.public>
