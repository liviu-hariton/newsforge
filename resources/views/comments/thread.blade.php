@php
    $tz = config('app.timezone');
    $locale = app()->getLocale();
@endphp
{{-- With reader accounts off nobody can write: a story without comments shows no thread at all. --}}
@if ($thread->enabled && ($thread->count > 0 || $reader || $signIn !== null))
    <section class="nf-comments" id="comments" aria-labelledby="comments-title">
        <div class="nf-comments__head">
            <h2 class="nf-comments__title" id="comments-title">{{ trans_choice('comments.title', $thread->count, ['count' => $thread->count]) }}</h2>
            @if ($thread->count > 1)
                <nav class="nf-comments__sort" aria-label="{{ __('comments.sort') }}">
                    @foreach (['recommended', 'newest'] as $order)
                        <a href="?comments={{ $order }}#comments" @if ($sort === $order) aria-current="true" @endif>{{ __('comments.sorts.'.$order) }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if ($thread->notice || $rules)
            <p class="nf-comments__notice" role="note">{{ $thread->notice }} @if ($rules)<a href="{{ $rules }}">{{ __('comments.rules') }}</a>@endif</p>
        @endif
        @if (session('comment_status'))<p class="nf-notice nf-notice--ok" role="status">{{ session('comment_status') }}</p>@endif
        @if ($thread->waiting > 0)<p class="nf-comments__waiting">{{ trans_choice('comments.waiting', $thread->waiting, ['count' => $thread->waiting]) }}</p>@endif

        @foreach ($thread->comments as $item)
            @include('comments.comment', ['item' => $item, 'reply' => false])
        @endforeach

        @if (! $thread->open || (! $reader && $signIn === null))
            <p class="nf-comments__closed">{{ __('comments.closed') }}</p>
        @elseif ($reader)
            <form method="POST" action="{{ route('comments.store', $articleId) }}" class="nf-comments__form" id="comment-form" novalidate>
                @csrf
                <label for="comment-body">{!! __('comments.write_as', ['name' => '<span>'.e($reader->name).'</span>']) !!}</label>
                <textarea id="comment-body" name="body" rows="4" maxlength="{{ $thread->maxLength }}" required @error('body', 'comments') aria-invalid="true" aria-describedby="comment-error" @enderror>{{ old('body') }}</textarea>
                @error('body', 'comments')<p class="nf-comments__error" id="comment-error" role="alert">{{ $message }}</p>@enderror
                <div class="nf-comments__submit"><span>{{ __('comments.real_name', ['max' => $thread->maxLength]) }}</span><button type="submit" class="nf-button nf-button--primary">{{ __('comments.publish') }}</button></div>
            </form>
        @else
            <p class="nf-comments__signin"><a href="{{ $signIn }}">{{ __('comments.sign_in') }}</a></p>
        @endif
    </section>
@endif
