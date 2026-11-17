@php
    $comment = $item['comment'];
    $initials = mb_strtoupper(collect(preg_split('/\s+/', trim($comment->author_name)) ?: [])->filter()->take(2)->map(fn (string $p): string => mb_substr($p, 0, 1))->join(''));
@endphp
@if ($comment->status !== 'published')
    {{-- Removed or taken down by its author: a note keeps the replies readable. --}}
    <p class="nf-comment__gone" role="note">{{ $comment->status === 'removed' ? __('comments.removed_note') : __('comments.deleted_note') }}@if ($comment->status === 'removed' && $rules) <a href="{{ $rules }}">{{ __('comments.why') }}</a>@endif</p>
    @foreach ($item['replies'] as $child)
        @include('comments.comment', ['item' => $child, 'reply' => true])
    @endforeach
@else
    <article @class(['nf-comment', 'nf-comment--featured' => $comment->is_featured, 'nf-comment--reply' => $reply]) id="comment-{{ $comment->id }}">
        @if ($comment->is_featured)<p class="nf-comment__featured">{{ __('comments.featured') }}</p>@endif
        <header class="nf-comment__head">
            <span @class(['nf-comment__avatar', 'nf-comment__avatar--staff' => $comment->isStaff()]) aria-hidden="true">{{ $initials }}</span>
            <span>
                <strong>{{ $comment->author_name }}</strong>
                @if ($comment->isStaff())<span class="nf-comment__badge nf-comment__badge--staff">{{ __('comments.badges.staff') }}</span>@elseif ($item['member'])<span class="nf-comment__badge">{{ __('comments.badges.member') }}</span>@endif
                <br><time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale(app()->getLocale())->diffForHumans() }}</time>@if ($comment->edited_at) · {{ __('comments.edited_label') }}@endif
            </span>
        </header>
        <div class="nf-comment__body">{!! nl2br(e($comment->body)) !!}</div>
        <div class="nf-comment__actions">
            @if ($reader && ! $item['own'] && ! $comment->isStaff())
                @foreach (['useful', 'informative'] as $kind)
                    <form method="POST" action="{{ route('comments.react', $comment->id) }}">
                        @csrf<input type="hidden" name="kind" value="{{ $kind }}">
                        <button type="submit" class="nf-comment__react" aria-pressed="{{ in_array($kind, $item['mine'], true) ? 'true' : 'false' }}">{{ __('comments.reactions.'.$kind) }}@if (($item['reactions'][$kind] ?? 0) > 0) · {{ $item['reactions'][$kind] }}@endif</button>
                    </form>
                @endforeach
            @elseif (array_sum($item['reactions']) > 0)
                <span class="nf-comment__counts">@foreach ($item['reactions'] as $kind => $count){{ __('comments.reactions.'.$kind) }} · {{ $count }}@if (! $loop->last), @endif @endforeach</span>
            @endif
            @if ($reader && $thread->open && ! $reply)
                <details class="nf-comment__reply">
                    <summary>{{ __('comments.reply') }}</summary>
                    <form method="POST" action="{{ route('comments.store', $comment->article_id) }}">
                        @csrf<input type="hidden" name="parent_id" value="{{ $comment->id }}">
                        <label class="visually-hidden" for="reply-{{ $comment->id }}">{{ __('comments.reply_to', ['name' => $comment->author_name]) }}</label>
                        <textarea id="reply-{{ $comment->id }}" name="body" rows="3" maxlength="{{ $thread->maxLength }}" required></textarea>
                        <button type="submit" class="nf-button nf-button--outline">{{ __('comments.reply') }}</button>
                    </form>
                </details>
            @endif
            @if ($item['can_edit'])
                <details class="nf-comment__reply">
                    <summary>{{ __('comments.edit') }}</summary>
                    <form method="POST" action="{{ route('comments.update', $comment->id) }}">
                        @csrf @method('PUT')
                        <label class="visually-hidden" for="edit-{{ $comment->id }}">{{ __('comments.edit') }}</label>
                        <textarea id="edit-{{ $comment->id }}" name="body" rows="3" maxlength="{{ $thread->maxLength }}" required>{{ $comment->body }}</textarea>
                        <button type="submit" class="nf-button nf-button--outline">{{ __('comments.save') }}</button>
                    </form>
                </details>
            @endif
            @if ($item['own'])
                <form method="POST" action="{{ route('comments.destroy', $comment->id) }}" class="nf-comment__end">@csrf @method('DELETE')<button type="submit" class="nf-comment__link">{{ __('comments.delete') }}</button></form>
            @elseif (! $comment->isStaff())
                <a class="nf-comment__link nf-comment__end" href="{{ route('comments.report', $comment->id) }}" rel="nofollow">{{ __('comments.report') }}</a>
            @endif
        </div>
        @foreach ($item['replies'] as $child)
            @include('comments.comment', ['item' => $child, 'reply' => true])
        @endforeach
    </article>
@endif
