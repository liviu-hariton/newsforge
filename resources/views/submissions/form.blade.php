<x-layouts.public :title="__('submissions.public.title')" robots="noindex, follow">
    <div class="nf-container nf-listing">
        <h1 class="nf-listing__title">{{ __('submissions.public.title') }}</h1>

        @if ($sent)
            <div class="nf-tips__sent" role="status">
                <h2>{{ __('submissions.public.sent_title') }}</h2>
                <p>{{ __('submissions.public.sent_text') }} <a href="{{ $account }}">{{ __('submissions.account.title') }}</a></p>
            </div>
        @else
            <p class="nf-listing__intro nf-questions__intro">{{ __('submissions.public.intro', ['newsroom' => $newsroom]) }}</p>

            @if ($errors->any())
                <div class="nf-tips__errors" role="alert"><p>{{ __('submissions.public.fix') }}</p><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="nf-tips__form nf-submit-form" novalidate>
                @csrf
                <div class="nf-field">
                    <label for="s-files">{{ __('submissions.public.files') }}</label>
                    <input id="s-files" name="files[]" type="file" multiple required accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm" aria-describedby="s-files-help" @if ($errors->has('files') || $errors->has('files.*')) aria-invalid="true" @endif>
                    <p class="nf-field__help" id="s-files-help">{{ __('submissions.public.files_help', ['count' => \App\Modules\Submissions\Http\Controllers\SubmissionController::MAX_FILES, 'mb' => intdiv(\App\Modules\Submissions\Http\Controllers\SubmissionController::MAX_TOTAL_KB, 1024)]) }}</p>
                </div>
                <div class="nf-field">
                    <label for="s-title">{{ __('submissions.public.what') }}</label>
                    <input id="s-title" name="title" type="text" maxlength="200" required value="{{ old('title') }}" @if ($errors->has('title')) aria-invalid="true" @endif>
                </div>
                <div class="nf-field">
                    <label for="s-description">{{ __('submissions.public.description') }}</label>
                    <textarea id="s-description" name="description" rows="5" maxlength="4000" required aria-describedby="s-description-help" @if ($errors->has('description')) aria-invalid="true" @endif>{{ old('description') }}</textarea>
                    <p class="nf-field__help" id="s-description-help">{{ __('submissions.public.description_help') }}</p>
                </div>
                <div class="nf-field">
                    <label for="s-place">{{ __('submissions.public.place') }} <span class="nf-field__optional">{{ __('submissions.public.optional') }}</span></label>
                    <input id="s-place" name="place" type="text" maxlength="200" value="{{ old('place') }}">
                </div>
                <div class="nf-field">
                    <label for="s-taken">{{ __('submissions.public.taken_on') }} <span class="nf-field__optional">{{ __('submissions.public.optional') }}</span></label>
                    <input id="s-taken" name="taken_on" type="date" max="{{ now()->toDateString() }}" value="{{ old('taken_on') }}">
                </div>

                <fieldset class="nf-field">
                    <legend>{{ __('submissions.public.people') }}</legend>
                    @foreach (['none', 'agreed', 'not_asked'] as $option)
                        <label class="nf-check"><input type="radio" name="people" value="{{ $option }}" @checked(old('people', 'none') === $option)> <span>{{ __('submissions.public.people_'.$option) }}</span></label>
                    @endforeach
                </fieldset>

                <fieldset class="nf-field">
                    <legend>{{ __('submissions.public.credit') }}</legend>
                    <label class="nf-check"><input type="radio" name="credit" value="name" @checked(old('credit', 'name') === 'name')> <span>{{ __('submissions.public.credit_name') }}</span></label>
                    <input id="s-credit-name" name="credit_name" type="text" maxlength="120" value="{{ old('credit_name', $reader->name) }}" aria-label="{{ __('submissions.public.credit_name_label') }}" @if ($errors->has('credit_name')) aria-invalid="true" @endif>
                    <label class="nf-check"><input type="radio" name="credit" value="reader" @checked(old('credit') === 'reader')> <span>{{ __('submissions.public.credit_reader') }}</span></label>
                </fieldset>

                <section class="nf-tips__promise" aria-labelledby="s-rights">
                    <h2 id="s-rights">{{ __('submissions.public.rights_title') }}</h2>
                    <p>{{ __('submissions.public.licence_text', ['newsroom' => $newsroom]) }}</p>
                </section>
                <label class="nf-check"><input type="checkbox" name="own" value="1" required @checked(old('own'))> <span>{{ __('submissions.public.own') }}</span></label>
                <label class="nf-check"><input type="checkbox" name="licence" value="1" required @checked(old('licence'))> <span>{{ __('submissions.public.licence', ['newsroom' => $newsroom]) }}</span></label>

                <button type="submit" class="nf-tips__submit">{{ __('submissions.public.send') }}</button>
            </form>
        @endif
    </div>
</x-layouts.public>
