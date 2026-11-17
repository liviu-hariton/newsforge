@php $tz = config('app.timezone'); @endphp
<x-audience.account :title="$title" :section="$section" :pages="$pages" :locale="$locale" :reader="$reader">
    @if ($comments->isEmpty())
        <p class="nf-account__empty">{{ __('comments.account.empty') }}</p>
    @else
        <ul class="nf-account__stories">
            @foreach ($comments as $comment)
                @php($story = $stories[$comment->article_id] ?? null)
                <li class="nf-my-comment">
                    <div>
                        <p class="nf-my-comment__where">@if ($story)<a href="{{ $story->url }}#comment-{{ $comment->id }}">{{ $story->headline }}</a>@endif · <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->timezone($tz)->locale($locale)->translatedFormat('j M Y, H:i') }}</time></p>
                        <p class="nf-my-comment__body">{{ \Illuminate\Support\Str::limit($comment->body, 300) }}</p>
                        @php($decision = $comment->decisions->where('action', 'removed')->last())
                        @if ($comment->status === 'removed' && $decision)
                            <p class="nf-my-comment__decision">{{ __('comments.account.removed', ['category' => __('comments.categories.'.$decision->category), 'reference' => $decision->id]) }}</p>
                        @endif
                    </div>
                    <span @class(['nf-state', 'nf-state--success' => $comment->status === 'published', 'nf-state--neutral' => $comment->status === 'pending', 'nf-state--danger' => $comment->status === 'removed'])>{{ __('comments.statuses.'.$comment->status) }}</span>
                </li>
            @endforeach
        </ul>
        <p class="nf-field__help">{{ __('comments.account.edit_help', ['minutes' => $editMinutes]) }}</p>
    @endif
</x-audience.account>
