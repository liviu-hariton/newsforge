@if ($prompt)
    <aside @class(['nf-prompt', 'nf-prompt--'.$prompt->kind]) aria-labelledby="prompt-{{ $prompt->id }}">
        <h2 class="nf-prompt__headline" id="prompt-{{ $prompt->id }}">{{ $prompt->headline }}</h2>
        @if ($prompt->text)<p class="nf-prompt__text">{{ $prompt->text }}</p>@endif
        @if ($prompt->kind === 'newsletter' && $prompt->newsletterListId)
            {{-- Subscribes right here (double opt-in, like the newsletters page). --}}
            <form method="POST" action="{{ $newsletterAction }}" class="nf-prompt__form">
                @csrf
                <input type="hidden" name="lists[]" value="{{ $prompt->newsletterListId }}">
                <label class="visually-hidden" for="prompt-email-{{ $prompt->id }}">{{ __('newsletters.public.email') }}</label>
                <div class="nf-prompt__row">
                    <input id="prompt-email-{{ $prompt->id }}" name="email" type="email" autocomplete="email" required maxlength="190" placeholder="{{ __('newsletters.public.email') }}">
                    <button type="submit" class="nf-button nf-button--primary">{{ $prompt->button }}</button>
                </div>
                <label class="nf-check"><input type="checkbox" name="consent" value="1" required> <span>{{ __('newsletters.public.consent') }}</span></label>
            </form>
        @else
            <a class="nf-button nf-button--primary" href="{{ $prompt->url }}" rel="nofollow">{{ $prompt->button }}</a>
        @endif
    </aside>
@endif
