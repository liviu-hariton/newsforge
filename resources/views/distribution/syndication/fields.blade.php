{{-- A partner's text access and sections, for the add and edit forms. --}}
@if ($partner)
    <x-form.field name="name" id="{{ $prefix }}-name" :label="__('distribution.syndication.name')" :value="$partner->name" maxlength="120" required />
@endif
<x-form.switch name="full_text" id="{{ $prefix }}-full-text" :label="__('distribution.syndication.full_text')" :checked="(bool) $partner?->full_text" :help="__('distribution.syndication.full_text_help')" />
<fieldset class="mb-3">
    <legend class="form-label">{{ __('distribution.syndication.sections') }}</legend>
    <div class="nf-check-columns">
        @foreach ($categories as ['term' => $category, 'depth' => $depth])
            <label class="form-check" @if ($depth > 0) style="margin-inline-start: {{ $depth * 1.25 }}rem" @endif>
                <input class="form-check-input" type="checkbox" name="category_ids[]" value="{{ $category->id }}" @checked(in_array($category->id, $partner?->category_ids ?? [], true))>
                <span class="form-check-label">{{ $category->name }}</span>
            </label>
        @endforeach
    </div>
    <div class="form-text">{{ __('distribution.syndication.sections_help') }}</div>
</fieldset>
