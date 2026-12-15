{{-- A wire source's fields, for the add and edit forms. Old input belongs to the form that was sent. --}}
@php($mine = $source ? (int) old('source_id') === $source->id : old('source_id') === null)
<x-form.field name="name" id="{{ $prefix }}-name" :label="__('wire.sources.name')" :value="$mine ? old('name', $source?->name) : $source?->name" maxlength="120" required />
<x-form.field name="format" id="{{ $prefix }}-format" type="select" :label="__('wire.sources.format')">
    @foreach ($formats as $format)
        <option value="{{ $format }}" @selected(($mine ? old('format', $source?->format) : $source?->format) === $format)>{{ __('wire.sources.formats.'.$format) }}</option>
    @endforeach
</x-form.field>
<x-form.field name="url" id="{{ $prefix }}-url" type="url" :label="__('wire.sources.url')" :value="$mine ? old('url', $source?->url) : $source?->url" maxlength="2048" class="font-monospace" :help="__('wire.sources.url_help')" />
<x-form.field name="auth_header" id="{{ $prefix }}-auth" type="password" :label="__('wire.sources.auth')" autocomplete="off" :help="$source?->auth_header ? __('wire.sources.auth_kept') : __('wire.sources.auth_help')" />
@if ($source?->auth_header)
    <x-form.checkbox name="clear_auth" id="{{ $prefix }}-clear-auth" :label="__('wire.sources.auth_clear')" />
@endif
<x-form.field name="interval_minutes" id="{{ $prefix }}-interval" type="number" min="5" max="1440" :label="__('wire.sources.interval')" :value="$mine ? old('interval_minutes', $source?->interval_minutes ?? 15) : ($source?->interval_minutes ?? 15)" class="nf-num" suffix="min" />
