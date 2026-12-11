{{-- The media picker shared by the editor and image fields ($store.nfPicker, resources/js/admin/editor.js). --}}
<div class="nf-picker" x-data x-show="$store.nfPicker.open" x-cloak role="dialog" aria-modal="true" aria-labelledby="nf-picker-title"
     x-on:keydown.escape.window="$store.nfPicker.open && $store.nfPicker.cancel()">
    <div class="nf-picker__backdrop" x-on:click="$store.nfPicker.cancel()"></div>
    <div class="nf-picker__dialog card">
        <div class="card-header">
            <h2 class="card-title" id="nf-picker-title">{{ __('media.pick') }}</h2>
            <button type="button" class="btn-close ms-auto" x-on:click="$store.nfPicker.cancel()" aria-label="{{ __('content.editor.link_cancel') }}"></button>
        </div>
        <div class="card-body">
            <label class="visually-hidden" for="nf-picker-q">{{ __('media.search') }}</label>
            <input id="nf-picker-q" type="search" class="form-control mb-3" placeholder="{{ __('media.search_placeholder') }}"
                   x-model="$store.nfPicker.query" x-on:input.debounce.300ms="$store.nfPicker.search()">
            <ul class="nf-picker__grid list-unstyled" aria-live="polite">
                <template x-for="item in $store.nfPicker.items" :key="item.id">
                    <li>
                        <button type="button" class="nf-picker__item" :class="{ 'is-selected': $store.nfPicker.isSelected(item) }" :aria-pressed="$store.nfPicker.isSelected(item)" x-on:click="$store.nfPicker.toggle(item)">
                            <img :src="item.thumb" alt="" width="160" height="160" loading="lazy">
                            <span class="nf-picker__title" x-text="item.title"></span>
                            <span class="nf-picker__credit" x-text="item.credit ?? ''"></span>
                        </button>
                    </li>
                </template>
            </ul>
            <p class="text-secondary" x-show="!$store.nfPicker.loading && $store.nfPicker.items.length === 0">{{ __('media.empty_heading') }} · <a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">{{ __('media.upload') }}</a></p>
        </div>
        <div class="card-footer" x-show="$store.nfPicker.multiple">
            <div class="d-flex justify-content-between align-items-center">
                <a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener">{{ __('media.upload') }}</a>
                <button type="button" class="btn btn-primary" x-on:click="$store.nfPicker.finish()" x-text="`{{ __('media.pick') }} (${$store.nfPicker.selected.length})`"></button>
            </div>
        </div>
    </div>
</div>
