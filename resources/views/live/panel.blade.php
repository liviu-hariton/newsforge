<section class="nf-panel__group" aria-labelledby="live-panel-title">
    <h3 class="h5" id="live-panel-title">{{ __('live.panel.title') }}</h3>
    @if ($coverage && $coverage->isLive())
        <p class="small"><span class="badge bg-red text-white me-1">{{ __('live.public.live') }}</span>{{ __('live.panel.running') }}</p>
        <a href="{{ route('admin.live.console', $articleId) }}" class="btn btn-sm w-100">{{ __('live.panel.open') }}</a>
    @elseif ($coverage)
        <a href="{{ route('admin.live.console', $articleId) }}" class="btn btn-sm w-100">{{ __('live.panel.open') }}</a>
    @elseif ($canRun)
        <p class="small text-secondary">{{ __('live.panel.help') }}</p>
        <button type="submit" form="live-start" class="btn btn-sm w-100"><x-icon name="broadcast" :size="16" class="me-1" />{{ __('live.console.start') }}</button>
    @endif
</section>
