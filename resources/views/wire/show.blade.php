@php($timezone = config('app.timezone'))
<x-layouts.admin :title="$item->headline">
    <x-slot:breadcrumbs><x-breadcrumbs :items="[__('wire.title') => route('admin.wire.index'), $item->headline]" /></x-slot:breadcrumbs>
    <x-slot:subtitle>{{ $item->source->name }} · {{ $item->published_at?->timezone($timezone)->translatedFormat('j M Y, H:i') }}@if ($item->byline) · {{ $item->byline }}@endif</x-slot:subtitle>
    <x-flash />

    <div class="row row-cards">
        <div class="col-12 col-xl-8">
            <section class="card" aria-labelledby="wire-copy">
                <div class="card-header"><h2 class="card-title" id="wire-copy">{{ __('wire.copy') }}</h2></div>
                <div class="card-body nf-wire-copy">
                    @if ($item->summary)<p class="lead">{{ $item->summary }}</p>@endif
                    @forelse ($item->paragraphs() as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @empty
                        <p class="text-secondary">{{ __('wire.no_text') }}</p>
                    @endforelse
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="card" aria-labelledby="wire-actions">
                <div class="card-header"><h2 class="card-title" id="wire-actions">{{ __('wire.use') }}</h2></div>
                <div class="card-body">
                    @if ($item->article_id)
                        <p class="small">{{ __('wire.used_by_story') }}</p>
                        <a href="{{ route('admin.content.articles.edit', $item->article_id) }}" class="btn w-100 mb-2">{{ __('wire.open_story') }}</a>
                    @elseif (auth()->user()?->can('content.create'))
                        <form method="POST" action="{{ route('admin.wire.rewrite', $item) }}">
                            @csrf
                            @if (count($editions) > 1)
                                <x-form.field name="locale" type="select" :label="__('wire.edition')">
                                    @foreach ($editions as $edition)
                                        <option value="{{ $edition }}" @selected(($item->language ?? $default) === $edition)>{{ strtoupper($edition) }}</option>
                                    @endforeach
                                </x-form.field>
                            @endif
                            <p class="small text-secondary">{{ __('wire.rewrite_help') }}</p>
                            <button type="submit" class="btn btn-primary w-100 mb-2"><x-icon name="pencil" class="me-1" />{{ __('wire.rewrite') }}</button>
                        </form>
                    @endif
                    @unless ($item->article_id)
                        <form method="POST" action="{{ route('admin.wire.dismiss', $item) }}">@csrf<button type="submit" class="btn btn-ghost-secondary w-100">{{ $item->status === 'dismissed' ? __('wire.restore') : __('wire.dismiss') }}</button></form>
                    @endunless
                    <dl class="nf-facts small mt-3 mb-0">
                        @if ($item->url)<dt>{{ __('wire.original') }}</dt><dd class="text-break"><a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer nofollow">{{ $item->url }}</a></dd>@endif
                        @if ($item->language)<dt>{{ __('wire.language') }}</dt><dd>{{ strtoupper($item->language) }}</dd>@endif
                        @if ($item->subjects)<dt>{{ __('wire.subjects') }}</dt><dd>{{ collect(resolve(\App\Modules\Taxonomy\Contracts\MediaTopics::class)->many($item->subjects))->map(fn ($t) => $t->label)->join(', ') }}</dd>@endif
                    </dl>
                </div>
            </section>
        </div>
    </div>
</x-layouts.admin>
