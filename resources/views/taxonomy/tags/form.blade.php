@php($editing = $term->exists)
@php($heading = $editing ? $term->name : __('taxonomy.tags.add'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('taxonomy.menu') => route('admin.taxonomy.categories.index'), __('taxonomy.sections.tags') => route('admin.taxonomy.tags.index'), $heading]" />
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ $editing ? route('admin.taxonomy.tags.update', $term) : route('admin.taxonomy.tags.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row row-cards">
            <div class="col-12 col-lg-7">
                <section class="card" aria-labelledby="term-main">
                    <div class="card-header"><h2 class="card-title" id="term-main">{{ __('taxonomy.details') }}</h2></div>
                    <div class="card-body">
                        <x-form.translated name="name" :label="__('taxonomy.name')" :values="$term->getTranslations('name')" autocomplete="off" required />
                        <x-form.translated name="slug" :label="__('taxonomy.slug')" :values="$term->getTranslations('slug')" prefix="/" class="font-monospace" :help="__('taxonomy.slug_help')" />
                        <x-form.translated name="description" type="textarea" rows="4" :label="__('taxonomy.description')" :values="$term->getTranslations('description')" :help="__('taxonomy.tags.description_help')" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-lg-5">
                @include('taxonomy.partials.seo')
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="{{ route('admin.taxonomy.tags.index') }}" class="btn btn-ghost-secondary">{{ __('taxonomy.cancel') }}</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? __('taxonomy.tags.save') : __('taxonomy.tags.create') }}</button>
        </div>
    </form>
</x-layouts.admin>
