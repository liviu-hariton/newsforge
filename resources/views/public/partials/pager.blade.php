{{-- Real paginated URLs under any infinite scroll (PLAN › Public site); each page is its own canonical. --}}
@if ($pages > 1)
    <nav class="nf-pager" aria-label="{{ __('content.public.page_of', ['page' => $page, 'pages' => $pages]) }}">
        @if ($page > 1)<a href="{{ $page === 2 ? $base : $base.'?page='.($page - 1) }}" rel="prev">{{ __('content.public.previous') }}</a>@endif
        <span>{{ __('content.public.page_of', ['page' => $page, 'pages' => $pages]) }}</span>
        @if ($page < $pages)<a href="{{ $base.'?page='.($page + 1) }}" rel="next">{{ __('content.public.next') }}</a>@endif
    </nav>
@endif
