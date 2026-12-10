@php
    use App\Modules\Search\Support\Highlighter;
    $title = $text !== '' ? __('search.title_for', ['q' => $text]) : __('search.title');
    $link = static fn (array $params): string => $base.(($qs = http_build_query(array_filter($params, static fn ($v) => $v !== null && $v !== ''))) !== '' ? '?'.$qs : '');
@endphp
<x-layouts.public :title="$title" robots="noindex, follow" :alternates="$alternates">
    <div class="nf-container nf-listing nf-search">
        <h1 class="nf-listing__title">{{ __('search.title') }}</h1>

        <form class="nf-search__form" role="search" method="GET" action="{{ $base }}">
            <div class="nf-search__bar">
                <label for="search-q" class="visually-hidden">{{ __('search.label') }}</label>
                <input id="search-q" class="nf-search__input" type="search" name="q" value="{{ $text }}" maxlength="200" autocomplete="off" enterkeyhint="search" @if (! $searched) autofocus @endif>
                <button type="submit" class="nf-search__submit">{{ __('search.submit') }}</button>
            </div>

            <details class="nf-search__filters" @if ($filters !== []) open @endif>
                <summary>{{ __('search.filters') }}@if ($filters !== []) <span class="nf-search__count">({{ count($filters) }})</span>@endif<x-icon name="chevron-down" :size="18" /></summary>
                <div class="nf-search__fields">
                    <div class="nf-search__field">
                        <label for="search-section">{{ __('search.section') }}</label>
                        <select id="search-section" name="section">
                            <option value="">{{ __('search.any_section') }}</option>
                            @foreach ($categories as $row)
                                <option value="{{ $row['term']->id }}" @selected(($filters['section'] ?? null) === $row['term']->id)>{{ $row['depth'] ? '— ' : '' }}{{ $row['term']->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="nf-search__field">
                        <label for="search-author">{{ __('search.author') }}</label>
                        <select id="search-author" name="author">
                            <option value="">{{ __('search.any_author') }}</option>
                            @foreach ($authors as $author)
                                <option value="{{ $author['id'] }}" @selected(($filters['author'] ?? null) === $author['id'])>{{ $author['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="nf-search__field">
                        <label for="search-genre">{{ __('search.genre') }}</label>
                        <select id="search-genre" name="genre">
                            <option value="">{{ __('search.any_genre') }}</option>
                            @foreach ($genres as $genre)
                                <option value="{{ $genre->value }}" @selected(($filters['genre'] ?? null) === $genre->value)>{{ $genre->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="nf-search__field">
                        <label for="search-period">{{ __('search.period') }}</label>
                        <select id="search-period" name="period">
                            <option value="">{{ __('search.any_time') }}</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period }}" @selected(($filters['period'] ?? null) === $period)>{{ __('search.periods.'.$period) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                @if ($sort->value !== 'relevance')<input type="hidden" name="sort" value="{{ $sort->value }}">@endif
                <div class="nf-search__actions">
                    <button type="submit" class="nf-search__apply">{{ __('search.apply') }}</button>
                    @if ($filters !== [])<a href="{{ $link(['q' => $text]) }}">{{ __('search.clear') }}</a>@endif
                </div>
            </details>
        </form>

        @if ($searched)
            <div class="nf-search__status">
                <p role="status">
                    @if ($result->total === 0)
                        {{ $text !== '' ? __('search.none_for', ['q' => $text]) : __('search.none') }}
                    @elseif ($result->approximate)
                        {{ trans_choice('search.similar', $result->total, ['count' => $result->total, 'q' => $text]) }}
                    @else
                        {{ $text !== '' ? trans_choice('search.found_for', $result->total, ['count' => number_format($result->total, 0, ',', '.'), 'q' => $text]) : trans_choice('search.found', $result->total, ['count' => number_format($result->total, 0, ',', '.')]) }}
                    @endif
                </p>
                @if ($result->total > 1 && $text !== '')
                    <p class="nf-search__sort">
                        <span class="visually-hidden">{{ __('search.sort_by') }}</span>
                        @foreach (App\Modules\Search\Data\SearchSort::cases() as $option)
                            @if (! $loop->first)<span aria-hidden="true">·</span>@endif
                            @if ($option === $sort)<span aria-current="true">{{ $option->label() }}</span>@else<a href="{{ $link([...$query, 'sort' => $option->value === 'relevance' ? null : $option->value]) }}">{{ $option->label() }}</a>@endif
                        @endforeach
                    </p>
                @endif
            </div>

            @if ($result->total === 0)
                <div class="nf-search__empty">
                    <p>{{ __('search.empty_help') }}</p>
                    @if ($filters !== [])<p><a href="{{ $link(['q' => $text]) }}">{{ __('search.search_everywhere') }}</a></p>@endif
                </div>
            @else
                <ol class="nf-results">
                    @foreach ($stories as $story)
                        @php($section = $story->categoryId !== null ? ($sections[$story->categoryId] ?? null) : null)
                        <li class="nf-result">
                            @if ($story->isPremium || $story->genre->isLabelled())
                                <p class="nf-result__labels">
                                    @if ($story->isPremium)<span class="nf-result__premium">{{ __('content.public.premium_label') }}</span>@endif
                                    @if ($story->isPremium && $story->genre->isLabelled())<span aria-hidden="true"> · </span>@endif
                                    @if ($story->genre->isLabelled()){{ $story->genre->label() }}@endif
                                </p>
                            @endif
                            <h2 class="nf-result__headline"><a href="{{ $story->url }}">{{ Highlighter::mark($story->headline, $text) }}</a></h2>
                            @if ($story->standfirst)<p class="nf-result__snippet">{{ Highlighter::mark($story->standfirst, $text) }}</p>@endif
                            <p class="nf-result__meta">
                                @if ($section)<a href="{{ $section->url }}">{{ $section->name }}</a> · @endif
                                @if ($story->authors !== []){{ collect($story->authors)->pluck('name')->join(', ') }} · @endif
                                <time datetime="{{ $story->publishedAt->toIso8601String() }}">{{ $story->publishedAt->timezone(config('app.timezone'))->locale($locale)->translatedFormat('j M Y') }}</time>
                            </p>
                        </li>
                    @endforeach
                </ol>

                @include('public.partials.pager', ['page' => $page, 'pages' => $pages, 'base' => $base, 'query' => $query])
            @endif
        @endif
    </div>
</x-layouts.public>
