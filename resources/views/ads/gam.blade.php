{{-- Google Ad Manager's publisher tag (GPT), loaded only after consent to advertising. --}}
@once
    <script async src="https://securepubads.g.doubleclick.net/tag/js/gpt.js" crossorigin="anonymous"></script>
    <script>window.googletag = window.googletag || { cmd: [] };</script>
@endonce
<div id="{{ $id }}" class="nf-ad__gpt" style="min-height: {{ min(array_map(static fn (array $size): int => $size[1], $sizes)) }}px"></div>
<script>
    googletag.cmd.push(function () {
        var slot = googletag.defineSlot(@js($unit), @js($sizes), @js($id)).addService(googletag.pubads());
        @foreach ($targeting as $key => $value)slot.setTargeting(@js($key), @js($value));@endforeach
        googletag.enableServices();
        googletag.display(@js($id));
    });
</script>
