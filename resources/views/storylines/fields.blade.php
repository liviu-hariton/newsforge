{{-- The storyline's own fields, for the new-storyline form and the edit page. --}}
<x-form.field name="title" id="{{ $prefix }}-title" :label="__('storylines.admin.title_label')" :value="$storyline?->title" maxlength="160" required :help="__('storylines.admin.title_help')" />
@if ($storyline)
    <x-form.field name="slug" id="{{ $prefix }}-slug" :label="__('storylines.admin.slug')" :value="$storyline->slug" maxlength="170" class="font-monospace" :help="__('storylines.admin.slug_help')" />
@endif
<x-form.field name="summary" id="{{ $prefix }}-summary" type="textarea" rows="{{ $storyline ? 6 : 3 }}" maxlength="5000" :label="__('storylines.admin.summary')" :value="$storyline?->summary" :help="__('storylines.admin.summary_help')" />
@if (count($locales) > 1)
    <x-form.field name="locale" id="{{ $prefix }}-locale" type="select" :label="__('storylines.admin.locale')">
        @foreach ($locales as $locale)
            <option value="{{ $locale }}" @selected(old('locale', $storyline?->locale ?? $default) === $locale)>{{ strtoupper($locale) }}</option>
        @endforeach
    </x-form.field>
@else
    <input type="hidden" name="locale" value="{{ $storyline?->locale ?? $default }}">
@endif
<x-form.field name="status" id="{{ $prefix }}-status" type="select" :label="__('storylines.admin.status')" :help="__('storylines.admin.status_help')">
    @foreach (\App\Modules\Storylines\Models\Storyline::STATUSES as $status)
        <option value="{{ $status }}" @selected(old('status', $storyline?->status ?? 'active') === $status)>{{ __('storylines.admin.statuses.'.$status) }}</option>
    @endforeach
</x-form.field>
