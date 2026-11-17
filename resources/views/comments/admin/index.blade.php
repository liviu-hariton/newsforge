@php $tz = config('app.timezone'); @endphp
<x-layouts.admin :title="__('comments.admin.title')">
    <x-slot:actions>
        <a href="{{ route('admin.comments.reports') }}" class="btn">{{ __('comments.admin.reports') }}</a>
        <a href="{{ route('admin.comments.transparency') }}" class="btn">{{ __('comments.admin.transparency') }}</a>
        @can('comments.manage')<a href="{{ route('admin.comments.settings') }}" class="btn">{{ __('comments.admin.settings') }}</a>@endcan
    </x-slot:actions>
    <x-flash />
    <form method="GET" class="d-flex flex-wrap gap-2 mb-3" role="search">
        @if ($article)<input type="hidden" name="article" value="{{ $article }}">@endif
        <label class="visually-hidden" for="mod-status">{{ __('comments.admin.state') }}</label>
        <select id="mod-status" name="status" class="form-select" style="max-width: 14rem">
            @foreach (['pending', 'published', 'removed'] as $option)<option value="{{ $option }}" @selected($status === $option)>{{ __('comments.statuses.'.$option) }}@if ($option === 'pending') ({{ $pending }})@endif</option>@endforeach
        </select>
        <label class="visually-hidden" for="mod-q">{{ __('comments.admin.search') }}</label>
        <input id="mod-q" type="search" name="q" value="{{ $search }}" class="form-control" style="max-width: 20rem" placeholder="{{ __('comments.admin.search_placeholder') }}">
        <button type="submit" class="btn">{{ __('comments.admin.search') }}</button>
    </form>
    @if ($article)
        <form method="POST" action="{{ route('admin.comments.thread') }}" class="mb-3">@csrf<input type="hidden" name="article" value="{{ $article }}"><input type="hidden" name="closed" value="{{ $closed ? 0 : 1 }}"><button type="submit" class="btn btn-sm">{{ $closed ? __('comments.panel.open') : __('comments.panel.close') }}</button></form>
    @endif
    <div class="d-grid gap-3">
        @forelse ($comments as $comment)
            @php($story = $stories[$comment->article_id] ?? null)
            <article class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between gap-3 mb-2 small text-secondary">
                        <span><strong class="text-body">{{ $comment->author_name }}</strong>@if ($comment->isStaff()) · {{ __('comments.badges.staff') }}@endif · {{ $comment->created_at->timezone($tz)->translatedFormat('j M, H:i') }}@if ($story) · <a href="{{ $story->url }}#comment-{{ $comment->id }}">{{ $story->headline }}</a>@endif</span>
                        @if ($comment->held_for && $comment->status === 'pending')<span class="badge bg-warning-lt">{{ __('comments.held_for.'.$comment->held_for) }}</span>@endif
                    </div>
                    <p class="mb-3" style="white-space: pre-line">{{ $comment->body }}</p>
                    <div class="d-flex flex-wrap gap-2 align-items-start">
                        @if ($comment->status === 'pending')
                            <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">@csrf<button type="submit" class="btn btn-sm btn-primary">{{ __('comments.admin.approve') }}</button></form>
                        @endif
                        @if ($comment->status === 'published')
                            <form method="POST" action="{{ route('admin.comments.feature', $comment) }}">@csrf<button type="submit" class="btn btn-sm">{{ $comment->is_featured ? __('comments.admin.unfeature') : __('comments.admin.feature') }}</button></form>
                        @endif
                        @if ($comment->status === 'removed')
                            <form method="POST" action="{{ route('admin.comments.restore', $comment) }}">@csrf<button type="submit" class="btn btn-sm">{{ __('comments.admin.restore') }}</button></form>
                        @else
                            <details>
                                <summary class="btn btn-sm btn-ghost-danger">{{ __('comments.admin.remove') }}</summary>
                                <form method="POST" action="{{ route('admin.comments.remove', $comment) }}" class="mt-2 d-grid gap-2" style="min-width: 18rem">
                                    @csrf
                                    <label class="form-label mb-0" for="ground-{{ $comment->id }}">{{ __('comments.admin.ground') }}</label>
                                    <select id="ground-{{ $comment->id }}" name="ground" class="form-select form-select-sm"><option value="terms">{{ __('comments.grounds.terms') }}</option><option value="illegal">{{ __('comments.grounds.illegal') }}</option></select>
                                    <label class="form-label mb-0" for="category-{{ $comment->id }}">{{ __('comments.admin.category') }}</label>
                                    <select id="category-{{ $comment->id }}" name="category" class="form-select form-select-sm">@foreach ($categories as $category)<option value="{{ $category }}">{{ __('comments.categories.'.$category) }}</option>@endforeach</select>
                                    <label class="form-label mb-0" for="explanation-{{ $comment->id }}">{{ __('comments.admin.explanation') }}</label>
                                    <textarea id="explanation-{{ $comment->id }}" name="explanation" rows="2" class="form-control form-control-sm" placeholder="{{ __('comments.admin.explanation_help') }}"></textarea>
                                    <button type="submit" class="btn btn-sm btn-danger">{{ __('comments.admin.remove_and_tell') }}</button>
                                </form>
                            </details>
                        @endif
                        @if ($comment->status === 'published')
                            <details>
                                <summary class="btn btn-sm">{{ __('comments.admin.reply') }}</summary>
                                <form method="POST" action="{{ route('admin.comments.reply', $comment) }}" class="mt-2 d-grid gap-2" style="min-width: 18rem">
                                    @csrf
                                    <label class="visually-hidden" for="staff-reply-{{ $comment->id }}">{{ __('comments.admin.reply') }}</label>
                                    <textarea id="staff-reply-{{ $comment->id }}" name="body" rows="3" class="form-control form-control-sm" required></textarea>
                                    <button type="submit" class="btn btn-sm btn-primary">{{ __('comments.admin.reply_as_newsroom') }}</button>
                                </form>
                            </details>
                        @endif
                        @if ($comment->reader_id)
                            <details>
                                <summary class="btn btn-sm btn-ghost-secondary">{{ __('comments.admin.commenter') }}</summary>
                                <form method="POST" action="{{ route('admin.comments.reader') }}" class="mt-2 d-grid gap-1">
                                    @csrf<input type="hidden" name="reader" value="{{ $comment->reader_id }}">
                                    <label class="form-check"><input type="checkbox" class="form-check-input" name="premoderate" value="1"><span class="form-check-label">{{ __('comments.admin.always_premoderate') }}</span></label>
                                    <label class="form-check"><input type="checkbox" class="form-check-input" name="blocked" value="1"><span class="form-check-label">{{ __('comments.admin.block') }}</span></label>
                                    <button type="submit" class="btn btn-sm">{{ __('comments.admin.save') }}</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <p class="text-secondary">{{ __('comments.admin.empty.'.$status) }}</p>
        @endforelse
    </div>
    <div class="mt-3">{{ $comments->links() }}</div>
</x-layouts.admin>
