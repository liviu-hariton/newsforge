@php($tz = config('app.timezone'))
<section class="nf-panel__group" aria-labelledby="plan-title">
    <h3 class="h5" id="plan-title">{{ __('planning.panel.title') }}</h3>
    <dl class="nf-facts small mb-2">
        @if ($item->due_at)<dt>{{ __('planning.fields.due_at') }}</dt><dd class="nf-num">{{ $item->due_at->timezone($tz)->translatedFormat('j M, H:i') }}</dd>@endif
        @if ($item->length)<dt>{{ __('planning.fields.length') }}</dt><dd>{{ $item->length }}</dd>@endif
        @if ($item->angle)<dt>{{ __('planning.fields.angle') }}</dt><dd>{{ $item->angle }}</dd>@endif
        @if ($item->needs_photo || $item->photographer)<dt>{{ __('planning.fields.photographer') }}</dt><dd>{{ $item->photographer?->name ?? __('planning.photo_needed') }}@if ($item->photo_note) · {{ $item->photo_note }}@endif</dd>@endif
    </dl>
    @if ($canPlan)<a href="{{ route('admin.planning.board', array_filter(['day' => $item->day?->toDateString()])) }}" class="small">{{ __('planning.panel.board') }}</a>@endif
</section>
