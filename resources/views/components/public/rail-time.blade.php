@props(['at', 'locale'])
{{-- A time in a "latest" rail: the hour for today's stories, the date for older ones (a bare hour would read as today). --}}
@php($local = $at->timezone(config('app.timezone'))->locale($locale))
<time datetime="{{ $at->toIso8601String() }}">{{ $local->isToday() ? $local->format('H:i') : ($local->isCurrentYear() ? $local->translatedFormat('j M') : $local->translatedFormat('j M Y')) }}</time>
