<x-layouts.admin :title="__('content.articles.title')">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('content.articles.title')]" />
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a href="{{ route('admin.content.articles.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('content.articles.new') }}</a>
    </x-slot:actions>

    <x-flash />

    <div class="card">
        <div class="card-body border-bottom">
            <x-filter-bar class="mb-0">
                <div class="col-sm-4">
                    <label class="form-label" for="q">{{ __('taxonomy.search') }}</label>
                    <input id="q" type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('content.articles.search_placeholder') }}">
                </div>
                <div class="col-sm-auto">
                    <label class="form-label" for="status">{{ __('content.articles.filters.status') }}</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">{{ __('content.articles.filters.all') }}</option>
                        @foreach (\App\Modules\Content\Data\ArticleStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-auto">
                    <label class="form-label" for="genre">{{ __('content.articles.filters.genre') }}</label>
                    <select id="genre" name="genre" class="form-select">
                        <option value="">{{ __('content.articles.filters.all') }}</option>
                        @foreach (\App\Modules\Content\Data\Genre::cases() as $case)
                            <option value="{{ $case->value }}" @selected($genre === $case)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-auto">
                    <label class="form-label" for="category">{{ __('content.articles.filters.category') }}</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">{{ __('content.articles.filters.all') }}</option>
                        @foreach ($categories as ['term' => $term, 'depth' => $depth])
                            <option value="{{ $term->id }}" @selected($category === $term->id)>{{ str_repeat('— ', $depth) }}{{ $term->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if (count($editions) > 1)
                    <div class="col-sm-auto">
                        <label class="form-label" for="locale">{{ __('content.articles.filters.edition') }}</label>
                        <select id="locale" name="locale" class="form-select">
                            <option value="">{{ __('content.articles.filters.all') }}</option>
                            @foreach ($editions as $edition)
                                <option value="{{ $edition }}" @selected($locale === $edition)>{{ strtoupper($edition) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @can('content.edit_any')
                    <div class="col-sm-auto d-flex align-items-end pb-2">
                        <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="mine" value="1" @checked($mine)> <span class="form-check-label">{{ __('content.articles.filters.mine') }}</span></label>
                    </div>
                @endcan
            </x-filter-bar>
        </div>

        @if ($articles->isEmpty())
            @if ($search !== '' || $status || $genre || $category)
                <x-empty-state filtered />
            @else
                <x-empty-state icon="news" :heading="__('content.articles.empty_heading')">
                    {{ __('content.articles.empty_text') }}
                    <x-slot:action><a href="{{ route('admin.content.articles.create') }}" class="btn btn-primary"><x-icon name="plus" class="me-1" />{{ __('content.articles.new') }}</a></x-slot:action>
                </x-empty-state>
            @endif
        @else
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('content.articles.columns.headline') }}</th>
                            <th scope="col">{{ __('content.articles.columns.category') }}</th>
                            <th scope="col">{{ __('content.articles.columns.authors') }}</th>
                            <th scope="col">{{ __('content.articles.columns.status') }}</th>
                            <th scope="col">{{ __('content.articles.columns.updated') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($articles as $article)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.content.articles.edit', $article) }}" class="fw-medium">{{ $article->headline ?: __('content.articles.untitled') }}</a>
                                    <div class="small text-secondary">
                                        {{ $article->genre->label() }}@if (count($editions) > 1) · {{ strtoupper($article->locale) }}@endif
                                        @if ($article->is_premium) · {{ __('content.public.premium_label') }}@endif
                                    </div>
                                </td>
                                <td>{{ $categoryNames[$article->category_id] ?? '—' }}</td>
                                <td>{{ $article->authors->pluck('name')->join(', ') ?: '—' }}</td>
                                <td><x-stage-badge :kind="$article->status->stageKind()">{{ $article->status->label() }}</x-stage-badge></td>
                                <td class="text-nowrap nf-num"><time datetime="{{ $article->updated_at?->toIso8601String() }}">{{ $article->updated_at?->timezone(config('app.timezone'))->translatedFormat('j M, H:i') }}</time></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-list-footer :items="$articles" />
        @endif
    </div>
</x-layouts.admin>
