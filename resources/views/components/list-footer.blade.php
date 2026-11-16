@props(['items', 'sizes' => [25, 50, 100]])
{{-- Under a paginated list: the range shown, rows per page, and the page links; filters are kept. --}}
@php($sizes = collect($sizes)->push($items->perPage())->unique()->sort()->values()->all())
@if ($items->total() > 0)
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
        <p class="m-0 text-secondary nf-num">{{ __('platform.list.showing', ['from' => $items->firstItem(), 'to' => $items->lastItem(), 'total' => $items->total()]) }}</p>
        <div class="d-flex flex-wrap align-items-center gap-3">
            @if ($items->total() > min($sizes))
                <form method="GET" class="d-flex align-items-center gap-2" x-data @change="$el.requestSubmit()">
                    @foreach (collect(request()->query())->except(['per_page', 'page']) as $key => $value)
                        @foreach ((array) $value as $index => $one)
                            <input type="hidden" name="{{ is_array($value) ? $key.'['.$index.']' : $key }}" value="{{ $one }}">
                        @endforeach
                    @endforeach
                    <label for="per-page" class="text-secondary text-nowrap mb-0">{{ __('platform.list.per_page') }}</label>
                    <select id="per-page" name="per_page" class="form-select form-select-sm w-auto nf-num">
                        @foreach ($sizes as $size)
                            <option value="{{ $size }}" @selected($items->perPage() === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="btn btn-sm">{{ __('platform.list.apply') }}</button></noscript>
                </form>
            @endif
            {{ $items->withQueryString()->onEachSide(1)->links('partials.admin.pagination') }}
        </div>
    </div>
@endif
