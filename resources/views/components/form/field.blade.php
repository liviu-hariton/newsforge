@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'help' => null,
    'prefix' => null,
    'suffix' => null,
    'bag' => 'default',
])
{{--
    Label + control + help + validation message, tied together for screen
    readers (aria-describedby, aria-invalid). Options go in the slot for a select.
    prefix / suffix: text in an input group, e.g. "lei" or "%".
    bag: the named error bag, for forms that post to Fortify (e.g. "updatePassword").
    <x-form.field name="sku" :label="__('catalog.sku')" required class="font-monospace" />
--}}
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $errorKey = str_replace(['[]', '[', ']'], ['', '.', ''], $name);
    $bagErrors = $errors->getBag($bag);
    $invalid = $bagErrors->has($errorKey);
    $describedBy = trim(($help ? $id.'-help ' : '').($invalid ? $id.'-error' : ''));
    $control = $attributes->except(['id'])
        ->class([$type === 'select' ? 'form-select' : 'form-control', 'is-invalid' => $invalid])
        ->merge(array_filter(['aria-describedby' => $describedBy ?: null, 'aria-invalid' => $invalid ? 'true' : null]));
@endphp
<div class="mb-3">
    <label @class(['form-label', 'required' => $required]) for="{{ $id }}">{{ $label }}@if ($required)<span class="visually-hidden"> ({{ __('platform.required') }})</span>@endif</label>

    @if ($prefix || $suffix)<div @class(['input-group', 'has-validation' => $invalid])>@endif
    @if ($prefix)<span class="input-group-text">{{ $prefix }}</span>@endif

    @if ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $control }}>{{ $slot }}</select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @required($required) {{ $control }}>{{ old($errorKey, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($errorKey, $value) }}" @required($required) {{ $control }}>
    @endif

    @if ($suffix)<span class="input-group-text">{{ $suffix }}</span>@endif
    @if ($invalid)
        <div class="invalid-feedback" id="{{ $id }}-error">{{ $bagErrors->first($errorKey) }}</div>
    @endif
    @if ($prefix || $suffix)</div>@endif

    @if ($help)
        <div class="form-text" id="{{ $id }}-help">{{ $help }}</div>
    @endif
</div>
