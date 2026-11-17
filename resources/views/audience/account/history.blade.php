<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    @if (! $reader->historyEnabled)
        <p class="nf-account__empty">{{ __('audience.history.off') }}</p>
        <p><a class="nf-button nf-button--outline" href="{{ $pages->url('preferences', $locale) }}#display">{{ __('audience.history.turn_on') }}</a></p>
    @elseif ($stories === [])
        <p class="nf-account__empty">{{ __('audience.history.empty') }}</p>
    @else
        <ul class="nf-account__stories">
            @foreach ($stories as $story)
                <li><x-public.story-card :story="$story" variant="text" :heading-level="2" /></li>
            @endforeach
        </ul>
        <form method="POST" action="{{ $pages->url('history', $locale) }}">
            @csrf @method('DELETE')
            <button type="submit" class="nf-button nf-button--outline">{{ __('audience.history.clear') }}</button>
        </form>
    @endif
</x-audience.account>
