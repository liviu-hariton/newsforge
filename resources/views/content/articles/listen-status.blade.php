{{-- The story's "Listen to this story" audio, for the desk: ready, being remade, or why there is none. --}}
@if ($narration)
    <div class="nf-panel__group">
        <h3 class="h5">{{ __('content.listen.admin') }}</h3>
        @if ($narration['state'] === 'ready')
            <p class="small mb-0">{{ __('content.listen.ready', ['model' => $narration['model'], 'size' => $narration['size']]) }} <a href="{{ $narration['url'] }}" target="_blank" rel="noopener">{{ __('content.listen.title') }}</a></p>
        @elseif ($narration['state'] === 'failed')
            <p class="small text-danger mb-0">{{ __('content.listen.failed', ['reason' => __('content.listen.reasons.'.$narration['reason'])]) }}</p>
        @else
            <p class="small text-secondary mb-0">{{ __('content.listen.stale') }}</p>
        @endif
    </div>
@endif
