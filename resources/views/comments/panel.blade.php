<section class="nf-panel__group" aria-labelledby="comments-panel-title">
    <h3 class="h5" id="comments-panel-title">{{ __('comments.panel.title') }}</h3>
    <p class="small mb-2">{{ trans_choice('comments.panel.published', $published, ['count' => $published]) }}@if ($pending > 0) · <a href="{{ route('admin.comments.index', ['article' => $articleId]) }}">{{ trans_choice('comments.panel.pending', $pending, ['count' => $pending]) }}</a>@endif</p>
    <div class="d-flex gap-3 small">
        <a href="{{ route('admin.comments.index', ['article' => $articleId, 'status' => 'published']) }}">{{ __('comments.panel.moderate') }}</a>
        <button type="submit" form="comments-thread-toggle" class="btn btn-link btn-sm p-0">{{ $closed ? __('comments.panel.open') : __('comments.panel.close') }}</button>
    </div>
</section>
