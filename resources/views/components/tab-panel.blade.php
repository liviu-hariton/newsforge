@props(['name'])
{{-- One panel of <x-tabs>; hidden until its tab is chosen. --}}
<div id="panel-{{ $name }}" role="tabpanel" aria-labelledby="tab-{{ $name }}" x-show="tab === @js($name)" x-cloak {{ $attributes }}>
    {{ $slot }}
</div>
