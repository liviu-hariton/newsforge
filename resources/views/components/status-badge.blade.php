@props(['tone' => 'neutral', 'icon' => null])
{{--
    A status: never colour alone (WCAG 1.4.1), so every tone has an icon and the slot holds the word.
    tone: success | warning | danger | info | pending | primary | neutral
    <x-status-badge tone="success">Validată</x-status-badge>
--}}
@php
    [$classes, $defaultIcon] = match ($tone) {
        'success' => ['bg-success-subtle text-success-emphasis', 'circle-check'],
        'warning' => ['bg-warning-subtle text-warning-emphasis', 'alert-triangle'],
        'danger' => ['bg-danger-subtle text-danger-emphasis', 'circle-x'],
        'info' => ['bg-info-subtle text-info-emphasis', 'info-circle'],
        'pending' => ['bg-warning-subtle text-warning-emphasis', 'clock'],
        'primary' => ['bg-primary-subtle text-primary-emphasis', null],
        default => ['bg-secondary-subtle text-secondary-emphasis', null],
    };
    $icon ??= $defaultIcon;
@endphp
<span {{ $attributes->class(['badge', $classes]) }}>
    @if ($icon)<x-icon :name="$icon" :size="14" class="me-1" />@endif{{ $slot }}
</span>
