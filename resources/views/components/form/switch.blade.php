@props(['name', 'label', 'checked' => false, 'help' => null])
{{-- An on/off setting: a real checkbox with role="switch"; the hidden 0 makes "off" submit. --}}
@php($id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name)))
<div class="mb-3">
    <label class="form-check form-switch mb-0" for="{{ $id }}">
        <input type="hidden" name="{{ $name }}" value="0">
        <input id="{{ $id }}" type="checkbox" role="switch" name="{{ $name }}" value="1" @checked(old($name, $checked))
            @if ($help) aria-describedby="{{ $id }}-help" @endif {{ $attributes->except('id')->class(['form-check-input']) }}>
        <span class="form-check-label">{{ $label }}</span>
        @if ($help)
            <span class="form-check-description" id="{{ $id }}-help">{{ $help }}</span>
        @endif
    </label>
    @error($name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
