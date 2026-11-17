<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    @if ($chips === [])
        <p class="nf-account__empty">{{ __('audience.lists.following_empty') }}</p>
    @else
        <ul class="nf-chips">
            @foreach ($chips as $chip)
                <li class="nf-chip">
                    @if ($chip['url'])<a href="{{ $chip['url'] }}">{{ $chip['name'] }}</a>@else<span>{{ $chip['name'] }}</span>@endif
                    <form method="POST" action="{{ $pages->url('following', $locale) }}">
                        @csrf
                        <input type="hidden" name="type" value="{{ $chip['type'] }}">
                        <input type="hidden" name="id" value="{{ $chip['id'] }}">
                        <input type="hidden" name="following" value="0">
                        <button type="submit" class="nf-chip__remove" aria-label="{{ __('audience.lists.unfollow_label', ['name' => $chip['name']]) }}"><x-icon name="x" :size="16" /></button>
                    </form>
                </li>
            @endforeach
        </ul>
        <p class="nf-account__lead">{{ __('audience.lists.following_intro') }}</p>
        @if ($stories === [])
            <p class="nf-account__empty">{{ __('audience.lists.following_none') }}</p>
        @else
            <ul class="nf-account__stories">
                @foreach ($stories as $story)
                    <li><x-public.story-card :story="$story" variant="text" :heading-level="2" /></li>
                @endforeach
            </ul>
        @endif
    @endif
</x-audience.account>
