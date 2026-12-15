{{-- At the end of a story: a question the newsroom could answer next. Never published; it goes to the newsroom's question inbox. --}}
<aside class="nf-ask" id="ask" aria-labelledby="ask-title">
    <h2 class="nf-ask__title" id="ask-title">{{ __('engagement.questions.public.story_title') }}</h2>
    @if ($sent)
        <p class="nf-ask__thanks" role="status">{{ __('engagement.questions.public.thanks') }}</p>
    @else
        <p class="nf-ask__text">{{ __('engagement.questions.public.story_text') }}</p>
        <form method="POST" action="{{ route('questions.store') }}" novalidate>
            @csrf
            <input type="hidden" name="article_id" value="{{ $articleId }}">
            <div class="nf-tips__trap" aria-hidden="true"><label for="ask-website">Website</label><input id="ask-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            <div class="nf-field">
                <label class="visually-hidden" for="ask-question">{{ __('engagement.questions.public.question') }}</label>
                <textarea id="ask-question" name="question" rows="2" maxlength="1000" required placeholder="{{ __('engagement.questions.public.placeholder') }}" @if ($errors->question->has('question')) aria-invalid="true" aria-describedby="ask-question-error" @endif>{{ old('question') }}</textarea>
                @if ($errors->question->has('question'))<p class="nf-field__error" id="ask-question-error">{{ $errors->question->first('question') }}</p>@endif
            </div>
            <details class="nf-ask__more" @if ($errors->question->has('email')) open @endif>
                <summary>{{ __('engagement.questions.public.notify_summary') }}</summary>
                <div class="nf-field">
                    <label for="ask-email">{{ __('engagement.questions.public.email') }}</label>
                    <input id="ask-email" name="email" type="email" autocomplete="email" maxlength="190" value="{{ old('email') }}" @if ($errors->question->has('email')) aria-invalid="true" aria-describedby="ask-email-error" @endif>
                    @if ($errors->question->has('email'))<p class="nf-field__error" id="ask-email-error">{{ $errors->question->first('email') }}</p>@endif
                </div>
                <label class="nf-check"><input type="checkbox" name="notify" value="1" @checked(old('notify'))> <span>{{ __('engagement.questions.public.notify') }}</span></label>
            </details>
            <button type="submit" class="nf-button nf-button--primary">{{ __('engagement.questions.public.send') }}</button>
        </form>
    @endif
</aside>
