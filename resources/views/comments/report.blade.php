<x-layouts.public :title="__('comments.report_form.title')" robots="noindex, nofollow">
    <div class="nf-container nf-auth">
        <h1 class="nf-auth__title">{{ __('comments.report_form.title') }}</h1>
        <p class="nf-auth__intro">{{ __('comments.report_form.intro') }}</p>
        <blockquote class="nf-reported"><p>{{ \Illuminate\Support\Str::limit($comment->body, 400) }}</p><footer>{{ $comment->author_name }}@if ($story) · <a href="{{ $story->url }}#comment-{{ $comment->id }}">{{ $story->headline }}</a>@endif</footer></blockquote>
        @if ($errors->any())<div class="nf-notice nf-notice--error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('comments.report.store', $comment->id) }}" class="nf-auth__form" novalidate>
            @csrf
            <fieldset class="nf-field">
                <legend>{{ __('comments.report_form.why') }}</legend>
                @foreach ($categories as $category)
                    <label class="nf-check"><input type="radio" name="category" value="{{ $category }}" required @checked(old('category') === $category)> <span>{{ __('comments.categories.'.$category) }}</span></label>
                @endforeach
            </fieldset>
            <div class="nf-field">
                <label for="report-explanation">{{ __('comments.report_form.explanation') }}</label>
                <textarea id="report-explanation" name="explanation" rows="4" required minlength="10" maxlength="3000" aria-describedby="report-explanation-help">{{ old('explanation') }}</textarea>
                <p class="nf-field__help" id="report-explanation-help">{{ __('comments.report_form.explanation_help') }}</p>
            </div>
            @unless ($reader)
                <div class="nf-field"><label for="report-name">{{ __('audience.fields.name') }}</label><input id="report-name" name="name" type="text" autocomplete="name" required maxlength="120" value="{{ old('name') }}"></div>
                <div class="nf-field"><label for="report-email">{{ __('audience.fields.email') }}</label><input id="report-email" name="email" type="email" autocomplete="email" required maxlength="190" value="{{ old('email') }}" aria-describedby="report-email-help"><p class="nf-field__help" id="report-email-help">{{ __('comments.report_form.email_help') }}</p></div>
            @endunless
            <label class="nf-check"><input type="checkbox" name="good_faith" value="1" required @checked(old('good_faith'))> <span>{{ __('comments.report_form.good_faith') }}</span></label>
            <div class="nf-tips__trap" aria-hidden="true"><label for="report-website">Website</label><input id="report-website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
            <button type="submit" class="nf-button nf-button--primary nf-button--block">{{ __('comments.report_form.send') }}</button>
        </form>
    </div>
</x-layouts.public>
