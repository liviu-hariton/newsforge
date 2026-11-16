@props(['tabs', 'fields' => [], 'default' => null, 'when' => []])
{{--
    Tabs for a long form or page (Tabler nav-tabs, Alpine). Panels are <x-tab-panel name="…">
    anywhere inside, so some can sit in the form and others outside it.
    tabs: key => label. fields: key => list of field-name prefixes whose errors belong to that tab.
    when: key => Alpine expression; the tab only shows while it is true (and you are moved off it when it turns false).
    Opens on the first tab with an error, else the #hash, else the default; the URL hash follows the tab.
    <x-tabs :tabs="['details' => 'Detalii', 'seo' => 'SEO']" :fields="['seo' => ['seo_']]">…</x-tabs>
--}}
@php
    $counts = [];
    foreach ($fields as $tab => $prefixes) {
        $counts[$tab] = collect($errors->keys())->filter(fn ($key) => collect($prefixes)->contains(fn ($prefix) => str_starts_with($key, $prefix)))->count();
    }
    $withErrors = array_key_first(array_filter($counts));
    $first = $withErrors ?? $default ?? array_key_first($tabs);
@endphp
<div {{ $attributes }} x-data="{
        tab: @js($first),
        keys: @js(array_keys($tabs)),
        init() {
            const hash = window.location.hash.slice(1);
            if (! @js($withErrors !== null) && this.keys.includes(hash)) this.tab = hash;
            this.$watch('tab', (value) => history.replaceState(null, '', '#' + value));
        },
        move(step) {
            const tabs = [...this.$refs.list.querySelectorAll('[role=tab]')].filter((tab) => tab.offsetParent !== null);
            const next = tabs[(tabs.indexOf(document.activeElement) + step + tabs.length) % tabs.length];
            next.focus();
            next.click();
        },
    }">
    @foreach ($when as $key => $expression)
        <div hidden x-effect="if (! ({{ $expression }}) && tab === @js($key)) tab = @js($default ?? array_key_first($tabs))"></div>
    @endforeach
    <ul class="nav nav-tabs mb-3 flex-nowrap overflow-x-auto" role="tablist" x-ref="list" @keydown.arrow-right.prevent="move(1)" @keydown.arrow-left.prevent="move(-1)">
        @foreach ($tabs as $key => $label)
            <li class="nav-item" role="presentation" @isset($when[$key]) x-show="{{ $when[$key] }}" @endisset>
                <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                        class="nav-link text-nowrap" :class="{ active: tab === @js($key) }" :aria-selected="tab === @js($key)" :tabindex="tab === @js($key) ? 0 : -1"
                        @click="tab = @js($key)">
                    {{ $label }}
                    @if (($counts[$key] ?? 0) > 0)
                        <span class="badge bg-danger-subtle text-danger-emphasis ms-2"><x-icon name="alert-triangle" :size="14" class="me-1" />{{ $counts[$key] }}<span class="visually-hidden"> {{ trans_choice('platform.tabs.errors', $counts[$key]) }}</span></span>
                    @endif
                </button>
            </li>
        @endforeach
    </ul>
    {{ $slot }}
</div>
