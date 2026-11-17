@php($editing = $author->exists)
@php($heading = $editing ? $author->name : __('content.authors.new'))
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.authors.title') => route('admin.content.authors.index'), $heading]" /></x-slot:breadcrumbs>
    @vite(['resources/js/admin/editor.js'])

    <form method="POST" action="{{ $editing ? route('admin.content.authors.update', $author) : route('admin.content.authors.store') }}" novalidate x-data x-init="$store.nfPicker.url = @js(route('admin.media.picker'))">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row row-cards">
            <div class="col-12 col-lg-7">
                <section class="card">
                    <div class="card-body">
                        <x-form.field name="name" :label="__('content.authors.name')" :value="$author->name" required autocomplete="off" />
                        <x-form.translated name="job_title" :label="__('content.authors.job_title')" :values="$author->getTranslations('job_title')" />
                        <x-form.translated name="bio" type="textarea" rows="5" :label="__('content.authors.bio')" :values="$author->getTranslations('bio')" />
                        <x-form.translated name="expertise" :label="__('content.authors.expertise')" :values="$author->getTranslations('expertise')" :help="__('content.authors.expertise_help')" />
                        <x-form.field name="profiles" type="textarea" rows="3" :label="__('content.authors.profiles')" :value="implode(PHP_EOL, $author->profiles ?? [])" :help="__('content.authors.profiles_help')" class="font-monospace" />
                    </div>
                </section>
            </div>
            <div class="col-12 col-lg-5">
                <section class="card">
                    <div class="card-body">
                        <div class="mb-3" x-data="nfImageField({ id: @js($author->photo_media_id), thumb: @js($photoThumb) })">
                            <span class="form-label d-block">{{ __('content.authors.photo') }}</span>
                            <input type="hidden" name="photo_media_id" :value="id ?? ''">
                            <template x-if="thumb"><img :src="thumb" alt="" class="nf-panel__thumb" width="160" height="160"></template>
                            <div class="d-flex gap-2 mt-2">
                                <button type="button" class="btn btn-sm" x-on:click="pick()">{{ __('media.pick') }}</button>
                                <button type="button" class="btn btn-sm btn-ghost-danger" x-show="id" x-on:click="clear()">{{ __('media.remove') }}</button>
                            </div>
                        </div>
                        <x-form.field name="user_id" type="select" :label="__('content.authors.user')">
                            <option value="">{{ __('content.authors.user_none') }}</option>
                            @foreach ($users as $staff)<option value="{{ $staff->id }}" @selected((string) old('user_id', $author->user_id) === (string) $staff->id)>{{ $staff->name }} ({{ $staff->email }})</option>@endforeach
                        </x-form.field>
                        <x-form.field name="email" type="email" :label="__('content.authors.email')" :value="$author->email" />
                        <x-form.field name="slug" :label="__('content.authors.slug')" :value="$author->slug" :prefix="'/autor/'" class="font-monospace" />
                        <x-form.switch name="is_active" :label="__('content.authors.active')" :checked="$author->is_active" :help="__('content.authors.active_help')" />
                    </div>
                </section>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="{{ route('admin.content.authors.index') }}" class="btn btn-ghost-secondary">{{ __('taxonomy.cancel') }}</a>
            <button type="submit" class="btn btn-primary">{{ __('content.editor.save') }}</button>
        </div>
    </form>
    @include('content.partials.media-picker')
</x-layouts.admin>
