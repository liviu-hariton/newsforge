{{-- The date tile (mockups/PublicCommunity › event card): month, day, weekday, on the newsroom's clock. --}}
@php($day = $start->timezone(config('app.timezone'))->locale($locale))
<time class="nf-datebox" datetime="{{ $start->toIso8601String() }}" aria-hidden="{{ ($decorative ?? false) ? 'true' : 'false' }}">
    <span class="nf-datebox__month">{{ $day->translatedFormat('M') }}</span>
    <span class="nf-datebox__day">{{ $day->format('j') }}</span>
    <span class="nf-datebox__weekday">{{ $day->translatedFormat('D') }}</span>
</time>
