@inject('editions', 'App\Modules\Platform\Contracts\Editions')
@php
    $editing = $page->exists;
    $heading = $editing ? $page->title : __('content.pages.new');
    $body = $page->getTranslation('body', $locale, false) ?: ['type' => 'doc', 'content' => [['type' => 'paragraph']]];
    $strings = ['placeholder' => __('content.editor.placeholder'), 'body' => __('content.pages.body'), 'image' => __('content.editor.block_labels.image'), 'gallery' => __('content.editor.block_labels.gallery'), 'embed' => __('content.editor.block_labels.embed'), 'pullquote' => __('content.editor.block_labels.pullquote'), 'caption_placeholder' => __('content.editor.caption_placeholder'), 'add_images' => __('content.editor.add_images'), 'embed_title' => __('content.editor.embed_title'), 'embed_help' => __('content.editor.embed_help'), 'quote_placeholder' => __('content.editor.quote_placeholder'), 'cite_placeholder' => __('content.editor.cite_placeholder'), 'factbox_title' => __('content.editor.factbox_title'), 'ratios' => __('content.editor.ratios'), 'blocks' => __('content.editor.blocks')];
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.pages.title') => route('admin.content.pages.index'), $heading]" /></x-slot:breadcrumbs>
    <x-flash />
    <script>window.nfEditorStrings = @js($strings);</script>
    @vite(['resources/js/admin/editor.js'])

    @if ($editing && count($editions->enabled()) > 1)
        <nav class="nav nav-underline mb-3" aria-label="{{ __('content.editor.edition') }}">
            @foreach ($editions->enabled() as $edition)
                <a href="{{ route('admin.content.pages.edit', [$page, 'locale' => $edition]) }}" @class(['nav-link', 'active' => $edition === $locale]) @if ($edition === $locale) aria-current="page" @endif>{{ __('content.pages.edition', ['edition' => strtoupper($edition)]) }}</a>
            @endforeach
        </nav>
    @endif

    <form method="POST" action="{{ $editing ? route('admin.content.pages.update', [$page, 'locale' => $locale]) : route('admin.content.pages.store') }}" novalidate
          x-data="nfArticleEditor({ body: @js($body), previewUrl: @js(route('admin.media.preview', ['item' => '__ID__', 'size' => 'thumb'])) })"
          x-init="$store.nfPicker.url = @js(route('admin.media.picker'))">
        @csrf
        @if ($editing) @method('PUT') @endif
        <input type="hidden" name="body" x-ref="input">
        <div class="nf-editor">
            <div class="nf-editor__canvas">
                <div class="nf-canvas">
                    <label class="visually-hidden" for="f-title">{{ __('content.pages.page_title') }}</label>
                    <textarea id="f-title" name="title" class="nf-canvas__headline @error('title') is-invalid @enderror" rows="1" maxlength="200" placeholder="{{ __('content.pages.page_title') }}" lang="{{ $locale }}">{{ old('title', $page->getTranslation('title', $locale, false)) }}</textarea>
                    @error('title')<div class="text-danger small">{{ $message }}</div>@enderror
                    <div class="nf-canvas__toolbar" role="toolbar" aria-label="{{ __('content.pages.body') }}">
                        @foreach (['bold' => 'bold', 'italic' => 'italic', 'link' => 'link', 'heading2' => 'h-2', 'heading3' => 'h-3', 'bulletList' => 'list', 'orderedList' => 'list-numbers', 'blockquote' => 'quote'] as $command => $icon)
                            <button type="button" class="btn btn-icon btn-ghost-secondary" :class="{ active: active.{{ $command }} }" x-on:click="run('{{ $command }}')" aria-label="{{ __('content.editor.toolbar.'.$command) }}"><x-icon :name="$icon" /></button>
                        @endforeach
                    </div>
                    <div class="nf-canvas__link" x-show="link.open" x-cloak>
                        <input type="url" class="form-control form-control-sm" x-ref="linkInput" x-model="link.href" placeholder="{{ __('content.editor.link_placeholder') }}" aria-label="{{ __('content.editor.toolbar.link') }}" x-on:keydown.enter.prevent="applyLink()" x-on:keydown.escape.prevent="cancelLink()">
                        <button type="button" class="btn btn-sm btn-primary" x-on:click="applyLink()">{{ __('content.editor.link_apply') }}</button>
                    </div>
                    <div class="nf-canvas__body-wrap" lang="{{ $locale }}">
                        <div x-ref="canvas"></div>
                        <ul class="nf-slash dropdown-menu show" x-show="slash.open" x-cloak role="listbox" :style="`top: ${slash.top}px; left: ${slash.left}px`">
                            <template x-for="(item, index) in slash.items" :key="item.key">
                                <li><button type="button" class="dropdown-item" :class="{ active: index === slash.index }" x-on:mousedown.prevent="choose(item)" x-text="label(item.key)"></button></li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>
            <aside class="nf-editor__panel">
                <div class="nf-panel__actions"><button type="submit" class="btn btn-primary">{{ __('content.pages.save') }}</button></div>
                <div class="nf-panel__body">
                    <x-form.switch name="is_published" :label="__('content.pages.published')" :checked="$page->is_published" :help="__('content.pages.published_help')" />
                    <x-form.field name="slug" :label="__('content.pages.slug')" :value="$page->getTranslation('slug', $locale, false)" prefix="/" class="font-monospace" />
                    <x-form.field name="trust_role" type="select" :label="__('content.pages.trust_role')" :help="__('content.pages.trust_role_help')">
                        <option value="">{{ __('content.pages.no_role') }}</option>
                        @foreach ($roles as $role)<option value="{{ $role }}" @selected(old('trust_role', $page->trust_role) === $role)>{{ __('content.pages.roles.'.$role) }}</option>@endforeach
                    </x-form.field>
                    <x-form.field name="seo_title" :label="__('content.editor.seo_title')" :value="$page->getTranslation('seo_title', $locale, false)" maxlength="70" />
                    <x-form.field name="seo_description" type="textarea" rows="3" :label="__('content.editor.seo_description')" :value="$page->getTranslation('seo_description', $locale, false)" maxlength="170" />
                </div>
            </aside>
        </div>
    </form>
    @include('content.partials.media-picker')
</x-layouts.admin>
