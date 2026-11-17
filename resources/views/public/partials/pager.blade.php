{{-- Real paginated URLs under any infinite scroll (PLAN › Public site); each page is its own canonical. $query keeps a search's parameters. --}}
@if ($pages > 1)
    @php($href = static fn (int $to): string => $base.(($qs = http_build_query([...($query ?? []), 'page' => $to > 1 ? $to : null])) !== '' ? '?'.$qs : ''))
    <nav class="nf-pager" aria-label="{{ __('content.public.page_of', ['page' => $page, 'pages' => $pages]) }}">
        @if ($page > 1)<a href="{{ $href($page - 1) }}" rel="prev">{{ __('content.public.previous') }}</a>@endif
        <span>{{ __('content.public.page_of', ['page' => $page, 'pages' => $pages]) }}</span>
        @if ($page < $pages)<a href="{{ $href($page + 1) }}" rel="next">{{ __('content.public.next') }}</a>@endif
    </nav>
@endif
