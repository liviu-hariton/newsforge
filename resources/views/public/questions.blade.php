<x-layouts.public :title="__('engagement.questions.public.title')" :description="__('engagement.questions.public.intro')" :canonical="route('questions')">
    <div class="nf-container nf-listing">
        <h1 class="nf-listing__title">{{ __('engagement.questions.public.title') }}</h1>
        <p class="nf-listing__intro nf-questions__intro">{{ __('engagement.questions.public.intro') }}</p>

        @if ($sent)
            <p class="nf-ask__thanks" role="status">{{ __('engagement.questions.public.thanks') }}</p>
        @endif

        <form method="POST" action="{{ route('questions.store') }}" class="nf-tips__form" novalidate>
            @csrf
            <div class="nf-tips__trap" aria-hidden="true"><label for="q-website">Website</label><input id="q-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            <div class="nf-field">
                <label for="q-question">{{ __('engagement.questions.public.question') }}</label>
                <textarea id="q-question" name="question" rows="5" maxlength="1000" required aria-describedby="q-question-help{{ $errors->question->has('question') ? ' q-question-error' : '' }}" @if ($errors->question->has('question')) aria-invalid="true" @endif>{{ old('question') }}</textarea>
                <p class="nf-field__help" id="q-question-help">{{ __('engagement.questions.public.question_help') }}</p>
                @if ($errors->question->has('question'))<p class="nf-field__error" id="q-question-error">{{ $errors->question->first('question') }}</p>@endif
            </div>
            <div class="nf-field">
                <label for="q-name">{{ __('engagement.questions.public.name') }} <span class="nf-field__optional">{{ __('engagement.questions.public.optional') }}</span></label>
                <input id="q-name" name="name" type="text" autocomplete="name" maxlength="120" value="{{ old('name') }}">
            </div>
            <div class="nf-field">
                <label for="q-email">{{ __('engagement.questions.public.email') }} <span class="nf-field__optional">{{ __('engagement.questions.public.optional') }}</span></label>
                <input id="q-email" name="email" type="email" autocomplete="email" maxlength="190" value="{{ old('email') }}" @if ($errors->question->has('email')) aria-invalid="true" aria-describedby="q-email-error" @endif>
                @if ($errors->question->has('email'))<p class="nf-field__error" id="q-email-error">{{ $errors->question->first('email') }}</p>@endif
            </div>
            <label class="nf-check"><input type="checkbox" name="notify" value="1" @checked(old('notify'))> <span>{{ __('engagement.questions.public.notify') }}</span></label>
            <p class="nf-field__help nf-questions__privacy">{{ __('engagement.questions.public.privacy', ['days' => \App\Modules\Engagement\Console\PruneQuestionsCommand::DAYS]) }}</p>
            <button type="submit" class="nf-tips__submit">{{ __('engagement.questions.public.send') }}</button>
        </form>
    </div>
</x-layouts.public>
