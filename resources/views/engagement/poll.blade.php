@php
    $locale = app()->getLocale();
    $closes = $poll->closesAt?->timezone(config('app.timezone'))->locale($locale)->translatedFormat('j M');
@endphp
<section class="nf-poll" id="poll-{{ $poll->id }}" aria-labelledby="poll-{{ $poll->id }}-q">
    <p class="nf-poll__kicker">{{ __('engagement.poll.kicker') }}</p>
    <h2 class="nf-poll__question" id="poll-{{ $poll->id }}-q">{{ $poll->question }}</h2>
    @if ($status)<p class="nf-poll__status" role="status">{{ $status }}</p>@endif

    @if ($poll->showResults)
        <ul class="nf-poll__results">
            @foreach ($poll->options as $option)
                <li @class(['nf-poll__result', 'nf-poll__result--mine' => $option['mine']])>
                    <span class="nf-poll__row"><span>{{ $option['label'] }}@if ($option['mine']) <span class="nf-poll__mine">· {{ __('engagement.poll.your_vote') }}</span>@endif</span><span class="nf-poll__pct">{{ $option['percent'] }}%</span></span>
                    <span class="nf-poll__bar" aria-hidden="true"><span style="width: {{ $option['percent'] }}%"></span></span>
                </li>
            @endforeach
        </ul>
        <p class="nf-poll__meta">{{ trans_choice('engagement.poll.voters', $poll->voters, ['count' => \Illuminate\Support\Number::format($poll->voters, locale: $locale)]) }} · {{ __('engagement.poll.not_representative') }}@unless ($poll->open) · {{ __('engagement.poll.closed') }}@endunless</p>
    @elseif ($poll->voted)
        <p class="nf-poll__meta">{{ __('engagement.poll.results_at_close') }}@if ($closes) {{ __('engagement.poll.closes', ['date' => $closes]) }}@endif</p>
    @elseif ($reader)
        <form method="POST" action="{{ route('polls.vote', $poll->id) }}" class="nf-poll__form">
            @csrf
            <input type="hidden" name="return" value="{{ $return }}">
            <fieldset>
                <legend class="visually-hidden">{{ $poll->multiple ? __('engagement.poll.choose_many') : __('engagement.poll.choose_one') }}</legend>
                @if ($poll->multiple)
                    @if ($poll->maxChoices)<p class="nf-poll__meta">{{ __('engagement.poll.at_most', ['count' => $poll->maxChoices]) }}</p>@endif
                    @foreach ($poll->options as $option)
                        <label class="nf-poll__choice"><input type="checkbox" name="options[]" value="{{ $option['id'] }}"> <span>{{ $option['label'] }}</span></label>
                    @endforeach
                    <button type="submit" class="nf-button nf-button--primary">{{ __('engagement.poll.vote') }}</button>
                @else
                    @foreach ($poll->options as $option)
                        <button type="submit" name="options[]" value="{{ $option['id'] }}" class="nf-poll__option">{{ $option['label'] }}</button>
                    @endforeach
                @endif
            </fieldset>
        </form>
        <p class="nf-poll__meta">{{ __('engagement.poll.one_vote') }}@if ($closes) · {{ __('engagement.poll.closes', ['date' => $closes]) }}@endif</p>
    @else
        <ul class="nf-poll__preview">
            @foreach ($poll->options as $option)<li>{{ $option['label'] }}</li>@endforeach
        </ul>
        @if ($signIn)
            <p class="nf-poll__meta"><a href="{{ $signIn }}">{{ __('engagement.poll.sign_in') }}</a>@if ($closes) · {{ __('engagement.poll.closes', ['date' => $closes]) }}@endif</p>
        @elseif ($closes)
            <p class="nf-poll__meta">{{ __('engagement.poll.closes', ['date' => $closes]) }}</p>
        @endif
    @endif
</section>
