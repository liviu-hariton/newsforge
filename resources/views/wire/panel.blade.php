{{-- The wire copy this story is rewritten from: plain text, for reference. --}}
<details class="nf-panel__group" aria-labelledby="wire-panel-title" open>
    <summary class="h5 mb-2" id="wire-panel-title"><x-icon name="rss" :size="16" class="me-1" />{{ __('wire.panel.title', ['source' => $item->source->name]) }}</summary>
    <p class="small fw-medium mb-1">{{ $item->headline }}</p>
    <div class="small text-secondary nf-wire-panel" tabindex="0" role="region" aria-label="{{ __('wire.copy') }}">
        @foreach ($item->paragraphs() as $paragraph)<p class="mb-2">{{ $paragraph }}</p>@endforeach
    </div>
    <a href="{{ route('admin.wire.show', $item) }}" class="small">{{ __('wire.panel.open') }}</a>
</details>
