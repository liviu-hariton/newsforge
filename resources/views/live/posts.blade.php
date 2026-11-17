@php($tz = config('app.timezone'))
@foreach ($posts as $post)
    <li @class(['nf-post', 'nf-post--'.$post->flag?->value => $post->flag, 'nf-post--key' => $post->isKey]) id="{{ ($pinned ?? false) ? 'pinned-' : 'post-' }}{{ $post->id }}" data-post="{{ $post->id }}">
        <div class="nf-post__time">
            <time datetime="{{ $post->publishedAt->toIso8601String() }}">{{ $post->publishedAt->timezone($tz)->format('H:i') }}</time>
            <span class="nf-post__ago">{{ $post->publishedAt->locale(app()->getLocale())->diffForHumans() }}</span>
        </div>
        <div class="nf-post__content">
            @if ($post->flag)<span class="nf-post__flag">{{ $post->flag->label() }}</span>@endif
            @if ($post->headline)<h3 class="nf-post__headline">{{ $post->headline }}</h3>@endif
            @foreach ($post->paragraphs() as $paragraph)<p>{{ $paragraph }}</p>@endforeach
            <p class="nf-post__meta">
                @if ($post->author !== '')<span>{{ $post->author }}</span> · @endif
                @if ($post->editedAt)<span>{{ __('live.public.edited') }}</span> · @endif
                <a href="{{ $url }}#post-{{ $post->id }}">{{ __('live.public.link') }}</a>
            </p>
        </div>
    </li>
@endforeach
