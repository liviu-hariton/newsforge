{{-- A show's fields, for the add and settings forms. --}}
<x-form.field name="title" id="{{ $prefix }}-title" :label="__('podcasts.admin.title_field')" :value="$podcast?->title" maxlength="200" required />
<x-form.field name="slug" id="{{ $prefix }}-slug" :label="__('podcasts.admin.slug')" :value="$podcast?->slug" maxlength="120" prefix="/podcast/" class="font-monospace" :help="__('podcasts.admin.slug_help')" />
<x-form.field name="description" id="{{ $prefix }}-description" type="textarea" rows="4" :label="__('podcasts.admin.description')" :value="$podcast?->description" maxlength="4000" required :help="__('podcasts.admin.description_help')" />
<x-form.field name="author" id="{{ $prefix }}-author" :label="__('podcasts.admin.author')" :value="$podcast?->author ?? $newsroomName" maxlength="200" required :help="__('podcasts.admin.author_help')" />
<x-form.field name="owner_email" id="{{ $prefix }}-owner" type="email" :label="__('podcasts.admin.owner_email')" :value="$podcast?->owner_email" maxlength="254" :help="__('podcasts.admin.owner_email_help')" />
<div class="row">
    @if (count($editions) > 1)
        <div class="col-sm-4">
            <x-form.field name="language" id="{{ $prefix }}-language" type="select" :label="__('podcasts.admin.language')">
                @foreach ($editions as $edition)<option value="{{ $edition }}" @selected(old('language', $podcast?->language ?? $default) === $edition)>{{ strtoupper($edition) }}</option>@endforeach
            </x-form.field>
        </div>
    @else
        <input type="hidden" name="language" value="{{ $podcast?->language ?? $default }}">
    @endif
    <div @class(['col-sm-8' => count($editions) > 1, 'col-12' => count($editions) <= 1])>
        <x-form.field name="category" id="{{ $prefix }}-category" type="select" :label="__('podcasts.admin.category')">
            @foreach ($categories as $category)<option value="{{ $category }}" @selected(old('category', $podcast?->category ?? 'News') === $category)>{{ $category }}</option>@endforeach
        </x-form.field>
    </div>
</div>
<x-form.field name="type" id="{{ $prefix }}-type" type="select" :label="__('podcasts.admin.type')">
    @foreach (['episodic', 'serial'] as $type)<option value="{{ $type }}" @selected(old('type', $podcast?->type ?? 'episodic') === $type)>{{ __('podcasts.admin.types.'.$type) }}</option>@endforeach
</x-form.field>
<x-form.field name="cover" id="{{ $prefix }}-cover" type="file" accept="image/jpeg,image/png" :label="__('podcasts.admin.cover')" :help="__('podcasts.admin.cover_help')" />
<x-form.switch name="explicit" id="{{ $prefix }}-explicit" :label="__('podcasts.admin.explicit')" :checked="(bool) $podcast?->explicit" />
@if ($podcast)
    <x-form.switch name="is_active" id="{{ $prefix }}-active" :label="__('podcasts.admin.active')" :checked="$podcast->is_active" />
@endif
