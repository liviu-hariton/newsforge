@props(['name', 'label', 'checked' => false, 'help' => null, 'flush' => false, 'value' => '1'])
{{--
    A checkbox. Single (name="newsletter"): a hidden 0 makes an unticked box submit.
    In a list (name="roles[]" with a value): ticked values arrive as an array; old input wins after a failed submit.
    flush: no bottom margin, for a checkbox inside a row.
--}}
@php
    $list = str_ends_with($name, '[]');
    $base = $list ? substr($name, 0, -2) : $name;
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $base).($list ? '-'.Str::slug((string) $value) : ''));
    $isChecked = $list
        ? (session()->hasOldInput() ? in_array((string) $value, array_map('strval', (array) old($base, [])), true) : $checked)
        : old($name, $checked);
    $invalid = ! $list && $errors->has($base);
@endphp
<div @class(['mb-3' => ! $flush && ! $list, 'mb-2' => $list])>
    <label class="form-check mb-0" for="{{ $id }}">
        @unless ($list)<input type="hidden" name="{{ $name }}" value="0">@endunless
        <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($isChecked)
            @if ($help || $invalid) aria-describedby="{{ trim(($help ? $id.'-help ' : '').($invalid ? $id.'-error' : '')) }}" @endif
            {{ $attributes->except('id')->class(['form-check-input', 'is-invalid' => $invalid]) }}>
        <span class="form-check-label">{{ $label }}</span>
        @if ($help)
            <span class="form-check-description" id="{{ $id }}-help">{{ $help }}</span>
        @endif
    </label>
    @if ($invalid)
        <div class="invalid-feedback d-block" id="{{ $id }}-error">{{ $errors->first($base) }}</div>
    @endif
</div>
