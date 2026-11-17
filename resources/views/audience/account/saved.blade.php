<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    @if ($stories === [])
        <p class="nf-account__empty">{{ __('audience.lists.saved_empty') }}</p>
    @else
        <ul class="nf-account__stories">
            @foreach ($stories as $story)
                <li>
                    <x-public.story-card :story="$story" variant="text" :heading-level="2" />
                    <form method="POST" action="{{ $pages->url('saved', $locale) }}">
                        @csrf
                        <input type="hidden" name="article_id" value="{{ $story->id }}">
                        <input type="hidden" name="saved" value="0">
                        <button type="submit" class="nf-link-button" aria-label="{{ __('audience.lists.remove_label', ['title' => $story->headline]) }}">{{ __('audience.lists.remove') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
        @include('public.partials.pager', ['page' => $pageNumber, 'pages' => $pageCount, 'base' => $pages->url('saved', $locale)])
    @endif
</x-audience.account>
