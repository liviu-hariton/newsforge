@php
    $tz = config('app.timezone');
    $pieces = static fn (array $parts) => collect($parts)->map(fn ($part) => match ($part[0]) {
        'del' => '<del>'.e($part[1]).'</del>',
        'ins' => '<ins>'.e($part[1]).'</ins>',
        default => e($part[1]),
    })->implode('');
    $title = __('content.revisions.diff_title', ['date' => $revision->created_at->timezone($tz)->translatedFormat('j M Y, H:i'), 'name' => $revision->user?->name ?? '—']);
@endphp
<x-layouts.admin :title="$article->headline">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('content.articles.title') => route('admin.content.articles.index'), $article->headline => route('admin.content.articles.edit', $article), __('content.revisions.changes')]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $title }}</x-slot:subtitle>
    <x-slot:actions>
        <nav class="btn-group" aria-label="{{ __('content.revisions.compare') }}">
            <a href="{{ route('admin.content.articles.diff', [$article, $revision]) }}" @class(['btn', 'active' => ! $current]) @if (! $current) aria-current="page" @endif>{{ __('content.revisions.against_previous') }}</a>
            <a href="{{ route('admin.content.articles.diff', [$article, $revision, 'against' => 'current']) }}" @class(['btn', 'active' => $current]) @if ($current) aria-current="page" @endif>{{ __('content.revisions.against_current') }}</a>
        </nav>
        @if ($canRestore)
            <form method="POST" action="{{ route('admin.content.articles.restore', [$article, $revision]) }}" data-confirm="{{ __('content.revisions.confirm_restore', ['date' => $revision->created_at->timezone($tz)->translatedFormat('j M, H:i')]) }}" data-confirm-button="{{ __('content.revisions.restore') }}">@csrf<button type="submit" class="btn btn-primary">{{ __('content.revisions.restore') }}</button></form>
        @endif
    </x-slot:actions>

    <div class="row row-cards nf-diff">
        <div class="col-12 col-xl-9">
            <article class="card">
                <div class="card-body">
                    <p class="small text-secondary">
                        @if ($current){{ __('content.revisions.reading_current') }}@elseif (! $before){{ __('content.revisions.first_version') }}@else{{ __('content.revisions.reading_previous', ['date' => $before->created_at->timezone($tz)->translatedFormat('j M, H:i')]) }}@endif
                    </p>

                    @if ($fields === [] && ! $bodyChanged && $other === [])
                        <x-empty-state icon="circle-check" :title="__('content.revisions.no_changes')" />
                    @endif

                    @foreach ($fields as $field => $parts)
                        <h2 class="nf-diff__label">{{ __('content.revisions.fields.'.$field) }}</h2>
                        <p @class(['nf-diff__text', 'nf-diff__text--headline' => $field === 'headline'])>{!! $pieces($parts) !!}</p>
                    @endforeach

                    @if ($bodyChanged)
                        <h2 class="nf-diff__label">{{ __('content.revisions.fields.body') }}</h2>
                        <div class="nf-diff__body">
                            @foreach ($body as $paragraph)
                                @php($kinds = array_unique(array_column($paragraph, 0)))
                                <p @class(['nf-diff__para', 'is-same' => $kinds === ['eq'], 'is-added' => $kinds === ['ins'], 'is-removed' => $kinds === ['del']])>{!! $pieces($paragraph) !!}</p>
                            @endforeach
                        </div>
                    @endif
                </div>
            </article>
        </div>
        <div class="col-12 col-xl-3">
            <section class="card">
                <div class="card-body small">
                    <h2 class="card-title">{{ __('content.revisions.also_changed') }}</h2>
                    @forelse ($other as $field)
                        <div>{{ __('content.revisions.fields.'.$field) }}</div>
                    @empty
                        <div class="text-secondary">{{ __('content.revisions.nothing_else') }}</div>
                    @endforelse
                    <hr>
                    <div class="d-flex flex-column gap-1">
                        <span><del>{{ __('content.revisions.legend_removed') }}</del></span>
                        <span><ins>{{ __('content.revisions.legend_added') }}</ins></span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
