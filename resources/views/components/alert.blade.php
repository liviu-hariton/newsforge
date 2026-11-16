@props(['tone' => 'info'])
{{-- A message on the page, with an icon so it never relies on colour: success | warning | danger | info. --}}
@php
    $icon = match ($tone) {
        'success' => 'circle-check',
        'warning' => 'alert-triangle',
        'danger' => 'circle-x',
        default => 'info-circle',
    };
@endphp
<div {{ $attributes->class(['alert', 'alert-'.$tone]) }} role="{{ in_array($tone, ['danger', 'warning'], true) ? 'alert' : 'status' }}">
    <div class="d-flex gap-2">
        <x-icon :name="$icon" :size="20" class="alert-icon flex-shrink-0" />
        <div>{{ $slot }}</div>
    </div>
</div>
