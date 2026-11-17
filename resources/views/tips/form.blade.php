{{-- The tip page: no third-party script, no cookie; errors shown here (there is no session to flash them). --}}
<x-layouts.public :title="__('tips.public.title')" :description="__('tips.public.intro')" :canonical="$action">
    <div class="nf-container nf-listing nf-tips">
        <h1 class="nf-listing__title">{{ __('tips.public.title') }}</h1>

        @if ($sent)
            <div class="nf-tips__sent" role="status">
                <h2>{{ __('tips.public.thanks') }}</h2>
                <p>{{ __('tips.public.thanks_text', ['days' => $settings->retention_days]) }}</p>
            </div>
        @else
            <p class="nf-tips__intro">{{ __('tips.public.intro') }}</p>

            <section class="nf-tips__promise" aria-labelledby="tips-promise">
                <h2 id="tips-promise">{{ __('tips.public.promise_title') }}</h2>
                <ul>
                    <li>{{ __('tips.public.promise_no_trace') }}</li>
                    <li>{{ __('tips.public.promise_encrypted') }}</li>
                    <li>{{ __('tips.public.promise_who') }}</li>
                    <li>{{ __('tips.public.promise_deleted', ['days' => $settings->retention_days]) }}</li>
                </ul>
                <p class="nf-tips__safer">
                    {{ __('tips.public.safer') }}
                    @if ($settings->signal) {{ __('tips.public.signal', ['signal' => $settings->signal]) }}@endif
                    @if ($settings->securedrop) {{ __('tips.public.securedrop', ['address' => $settings->securedrop]) }}@endif
                </p>
            </section>

            @if ($tipErrors->any())
                <div class="nf-tips__errors" role="alert">
                    <p>{{ __('tips.public.fix') }}</p>
                    <ul>@foreach ($tipErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="nf-tips__form" novalidate>
                <div class="nf-field">
                    <label for="tip-message">{{ __('tips.public.message') }}</label>
                    <textarea id="tip-message" name="message" rows="9" required maxlength="20000" aria-describedby="tip-message-help" @if ($tipErrors->has('message')) aria-invalid="true" @endif>{{ $old['message'] ?? '' }}</textarea>
                    <p class="nf-field__help" id="tip-message-help">{{ __('tips.public.message_help') }}</p>
                </div>
                <div class="nf-field">
                    <label for="tip-name">{{ __('tips.public.name') }} <span class="nf-field__optional">{{ __('tips.public.optional') }}</span></label>
                    <input id="tip-name" name="name" type="text" maxlength="200" autocomplete="off" value="{{ $old['name'] ?? '' }}">
                </div>
                <div class="nf-field">
                    <label for="tip-contact">{{ __('tips.public.contact') }} <span class="nf-field__optional">{{ __('tips.public.optional') }}</span></label>
                    <input id="tip-contact" name="contact" type="text" maxlength="500" autocomplete="off" value="{{ $old['contact'] ?? '' }}" aria-describedby="tip-contact-help">
                    <p class="nf-field__help" id="tip-contact-help">{{ __('tips.public.contact_help') }}</p>
                </div>
                <div class="nf-field">
                    <label for="tip-files">{{ __('tips.public.files') }} <span class="nf-field__optional">{{ __('tips.public.optional') }}</span></label>
                    <input id="tip-files" name="files[]" type="file" multiple aria-describedby="tip-files-help" @if ($tipErrors->has('files') || $tipErrors->has('files.*')) aria-invalid="true" @endif>
                    <p class="nf-field__help" id="tip-files-help">{{ __('tips.public.files_help', ['count' => $maxFiles, 'mb' => $maxMb]) }}</p>
                </div>
                <input type="hidden" name="t" value="{{ $token }}">
                <div class="nf-tips__trap" aria-hidden="true">
                    <label for="tip-website">Website</label>
                    <input id="tip-website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>
                <button type="submit" class="nf-tips__submit">{{ __('tips.public.send') }}</button>
            </form>
        @endif
    </div>
</x-layouts.public>
