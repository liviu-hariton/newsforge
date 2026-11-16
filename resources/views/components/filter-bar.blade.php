@props(['ignore' => ['page', 'per_page'], 'keep' => []])
{{--
    A list's filters in one row (GET). Fields go in the slot as columns
    (<div class="col-sm-auto">…</div>); selects and checkboxes apply when they
    change. The active-filter count and "Clear filters" appear once one is set.
    keep: query parameters that are not filters (a tab, a month): not counted, kept by Clear.
--}}
@php
    $active = collect(request()->query())->except([...$ignore, ...$keep])
        ->filter(fn ($value) => filled(is_array($value) ? array_filter($value) : $value))->count();
    $kept = http_build_query(request()->only($keep));
    $clearUrl = url()->current().($kept !== '' ? '?'.$kept : '');
@endphp
<form method="GET" role="search" {{ $attributes->class(['row g-2 align-items-end mb-3']) }}
      x-data @change="$event.target.matches('select, input[type=checkbox], input[type=date]') && $el.requestSubmit()">
    @if (request()->filled('per_page'))
        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
    @endif
    @foreach (request()->only($keep) as $key => $value)
        @unless (is_array($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endunless
    @endforeach
    {{ $slot }}
    <div class="col-sm-auto d-flex gap-2 align-items-center">
        <button type="submit" class="btn"><x-icon name="filter" :size="20" class="me-1" />{{ __('platform.list.filter') }}</button>
        @if ($active > 0)
            <a href="{{ $clearUrl }}" class="btn btn-ghost-secondary">{{ __('platform.list.clear_filters') }}</a>
            <span class="text-secondary small">{{ trans_choice('platform.list.active_filters', $active) }}</span>
        @endif
    </div>
</form>
