{{-- Page links for <x-list-footer> (Tabler pagination); the range shown is printed by the footer itself. --}}
@if ($paginator->hasPages())
    <nav aria-label="{{ __('platform.list.pagination') }}">
        <ul class="pagination m-0">
            <li @class(['page-item', 'disabled' => $paginator->onFirstPage()])>
                @if ($paginator->onFirstPage())
                    <span class="page-link" aria-hidden="true"><x-icon name="chevron-left" :size="16" /></span>
                @else
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('platform.list.previous') }}"><x-icon name="chevron-left" :size="16" /></a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="page-item disabled" aria-hidden="true"><span class="page-link">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <li class="page-item active"><span class="page-link nf-num" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li class="page-item"><a class="page-link nf-num" href="{{ $url }}" aria-label="{{ __('platform.list.page', ['page' => $page]) }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            <li @class(['page-item', 'disabled' => ! $paginator->hasMorePages()])>
                @if ($paginator->hasMorePages())
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('platform.list.next') }}"><x-icon name="chevron-right" :size="16" /></a>
                @else
                    <span class="page-link" aria-hidden="true"><x-icon name="chevron-right" :size="16" /></span>
                @endif
            </li>
        </ul>
    </nav>
@endif
