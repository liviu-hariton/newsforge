@props(['name', 'label', 'values' => [], 'type' => 'text', 'required' => false, 'help' => null, 'prefix' => null])
{{--
    One field per language edition, named name[ro], name[en]… With a single
    edition it looks like a plain field. Only the default edition's value is
    required; the others fall back to it on the site.
    <x-form.translated name="name" :label="__('taxonomy.name')" :values="$category->getTranslations('name')" required />
--}}
@inject('editions', 'App\Modules\Platform\Contracts\Editions')
@php($locales = $editions->enabled())
@foreach ($locales as $locale)
    <x-form.field
        :name="$name.'['.$locale.']'"
        :label="count($locales) > 1 ? $label.' ('.strtoupper($locale).')' : $label"
        :type="$type"
        :value="$values[$locale] ?? null"
        :required="$required && $locale === $editions->default()"
        :help="$loop->last ? $help : null"
        :prefix="is_callable($prefix) ? $prefix($locale) : $prefix"
        :lang="$locale"
        {{ $attributes }}
    >{{ $slot }}</x-form.field>
@endforeach
