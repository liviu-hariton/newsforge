@props(['kind' => 'draft', 'icon' => null])
{{--
    A workflow stage. Stage names come from each desk's configuration, so the
    colour follows the stage's kind (_docs/design › Tabler): draft | review |
    signoff | ready | published | stopped. Icon + word; colour is the second signal.
    <x-stage-badge kind="review">La corectură</x-stage-badge>
--}}
@php
    $icon ??= match ($kind) {
        'review' => 'eye',
        'signoff' => 'shield-check',
        'ready' => 'clock',
        'published' => 'circle-check',
        'stopped' => 'circle-x',
        default => 'pencil',
    };
@endphp
<span {{ $attributes->class(['badge', 'nf-stage--'.$kind]) }}>
    <x-icon :name="$icon" :size="14" class="me-1" />{{ $slot }}
</span>
