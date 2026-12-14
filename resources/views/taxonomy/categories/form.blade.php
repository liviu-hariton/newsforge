@php($editing = $category->exists)
@php($heading = $editing ? $category->name : __('taxonomy.categories.add'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('taxonomy.menu') => route('admin.taxonomy.categories.index'), __('taxonomy.sections.categories') => route('admin.taxonomy.categories.index'), $heading]" />
    </x-slot:breadcrumbs>

    <form method="POST" action="{{ $editing ? route('admin.taxonomy.categories.update', $category) : route('admin.taxonomy.categories.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row row-cards">
            <div class="col-12 col-lg-7">
                <section class="card" aria-labelledby="term-main">
                    <div class="card-header"><h2 class="card-title" id="term-main">{{ __('taxonomy.details') }}</h2></div>
                    <div class="card-body">
                        <x-form.translated name="name" :label="__('taxonomy.name')" :values="$category->getTranslations('name')" autocomplete="off" required />
                        <x-form.field name="parent_id" type="select" :label="__('taxonomy.categories.parent')" :help="$editing ? __('taxonomy.categories.parent_help') : null">
                            <option value="">{{ __('taxonomy.categories.top_level') }}</option>
                            @foreach ($parents as ['category' => $parent, 'depth' => $depth])
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ str_repeat('— ', $depth) }}{{ $parent->name }}</option>
                            @endforeach
                        </x-form.field>
                        <x-form.translated name="slug" :label="__('taxonomy.slug')" :values="$category->getTranslations('slug')" class="font-monospace" :help="__('taxonomy.slug_help')" />
                        <x-form.field name="media_topic" :label="__('taxonomy.media_topic')" :value="old('media_topic', resolve(\App\Modules\Taxonomy\Contracts\MediaTopics::class)->display($category->media_topic))" list="media-topics" autocomplete="off" :help="__('taxonomy.media_topic_help')" />
                        <x-media-topic-list />
                        <x-form.translated name="description" type="textarea" rows="4" :label="__('taxonomy.description')" :values="$category->getTranslations('description')" :help="__('taxonomy.categories.description_help')" />
                        <div class="row">
                            <div class="col-sm-4">
                                <x-form.field name="position" type="number" :label="__('taxonomy.categories.position')" :value="$category->position" class="nf-num" :help="__('taxonomy.categories.position_help')" />
                            </div>
                        </div>
                        <x-form.switch name="is_active" :label="__('taxonomy.categories.visible')" :checked="$category->is_active" :help="__('taxonomy.categories.visible_help')" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-lg-5">
                @include('taxonomy.partials.seo', ['term' => $category])
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="{{ route('admin.taxonomy.categories.index') }}" class="btn btn-ghost-secondary">{{ __('taxonomy.cancel') }}</a>
            <button type="submit" class="btn btn-primary">{{ $editing ? __('taxonomy.categories.save') : __('taxonomy.categories.create') }}</button>
        </div>
    </form>
</x-layouts.admin>
