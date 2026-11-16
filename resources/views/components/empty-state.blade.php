@props(['filtered' => false, 'icon' => 'inbox', 'heading' => null])
{{--
    An empty list. First run (nothing yet): icon, heading, what to do, and an
    `action` slot for the first step. Filtered (nothing matches): says so.
    <x-empty-state icon="package" :heading="…">Adaugă primul produs sau importă un fișier CSV.<x-slot:action>…</x-slot:action></x-empty-state>
--}}
<div {{ $attributes->class(['empty']) }}>
    @if ($filtered)
        <div class="empty-icon"><x-icon name="filter" :size="32" /></div>
        <p class="empty-subtitle text-secondary">{{ __('platform.list.no_matches') }}</p>
    @else
        <div class="empty-icon"><x-icon :name="$icon" :size="32" /></div>
        @if ($heading)
            <p class="empty-title">{{ $heading }}</p>
        @endif
        <p class="empty-subtitle text-secondary">{{ $slot->isEmpty() ? __('platform.list.nothing_yet') : $slot }}</p>
        @isset($action)
            <div class="empty-action">{{ $action }}</div>
        @endisset
    @endif
</div>
