@php
    $exists = $article->exists;
    $heading = $exists ? ($article->headline ?: __('content.articles.untitled')) : __('content.editor.new');
    $published = $exists && $article->isPublished();
    $user = auth()->user();
    $canPublish = $user !== null && ($exists ? \App\Modules\Content\Support\ArticleRules::canPublish($user, $article) : $user->can('content.publish'));
    $canEdit = ! $exists || ($user !== null && \App\Modules\Content\Support\ArticleRules::canEdit($user, $article));
    $body = $article->body ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]];
    $timezone = config('app.timezone');
    $strings = [
        'placeholder' => __('content.editor.placeholder'), 'body' => __('content.editor.body'),
        'image' => __('content.editor.block_labels.image'), 'gallery' => __('content.editor.block_labels.gallery'),
        'embed' => __('content.editor.block_labels.embed'), 'pullquote' => __('content.editor.block_labels.pullquote'),
        'caption_placeholder' => __('content.editor.caption_placeholder'), 'add_images' => __('content.editor.add_images'),
        'embed_title' => __('content.editor.embed_title'), 'embed_help' => __('content.editor.embed_help'),
        'quote_placeholder' => __('content.editor.quote_placeholder'), 'cite_placeholder' => __('content.editor.cite_placeholder'),
        'factbox_title' => __('content.editor.factbox_title'), 'ratios' => __('content.editor.ratios'), 'blocks' => __('content.editor.blocks'),
        'poll' => __('content.editor.block_labels.poll'), 'poll_choose' => __('content.editor.poll_choose'), 'poll_help' => __('content.editor.poll_help'), 'poll_closed' => __('content.editor.poll_closed'),
    ];
@endphp
<x-layouts.admin :title="$heading">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :items="[__('content.articles.title') => route('admin.content.articles.index'), $heading]" />
    </x-slot:breadcrumbs>
    <x-slot:subtitle>
        @if ($exists)
            <span class="font-monospace">#{{ $article->id }}</span> ·
            <x-stage-badge :kind="$article->status->stageKind()">{{ $article->status->label() }}</x-stage-badge>
            @if ($article->status === \App\Modules\Content\Data\ArticleStatus::Scheduled) · {{ $article->published_at?->timezone($timezone)->translatedFormat('j M Y, H:i') }}@endif
            @if ($url) · <a href="{{ $url }}" target="_blank" rel="noopener">{{ __('content.editor.view') }}<x-icon name="external-link" :size="16" class="ms-1" /></a>@endif
        @endif
    </x-slot:subtitle>

    <x-flash />
    @foreach ($panels as $extension)
        {{ $user ? $extension->header($article->id, $user) : '' }}
    @endforeach
    @error('lock')<x-alert tone="warning">{{ $message }}</x-alert>@enderror
    @if ($exists && $article->legal_hold_at !== null && ($hold = \App\Modules\Content\Models\LegalTakedown::query()->where('article_id', $article->id)->whereNull('lifted_at')->latest('id')->first()))
        <x-alert tone="danger">
            {{ __('content.takedown.held', ['date' => $hold->created_at->timezone($timezone)->translatedFormat('j M Y, H:i'), 'reason' => $hold->reason->label()]) }}
            @can('legal.manage') <a href="{{ route('admin.content.legal.show', $hold) }}">{{ __('content.takedown.held_link') }}</a>@endcan
        </x-alert>
    @endif
    @if ($errors->any())<x-alert tone="danger">{{ $errors->first() }}</x-alert>@endif
    @include('content.articles.translation-status')

    <script>window.nfEditorStrings = @js($strings);</script>
    @vite(['resources/js/admin/editor.js'])

    <form method="POST" action="{{ $exists ? route('admin.content.articles.update', $article) : route('admin.content.articles.store') }}" id="article-form" novalidate
          x-data="nfArticleEditor({ body: @js($body), previewUrl: @js(route('admin.media.preview', ['item' => '__ID__', 'size' => 'thumb'])), pollsUrl: @js(auth()->user()?->can('polls.manage') ? route('admin.polls.choices') : null) })"
          x-init="$store.nfPicker.url = @js(route('admin.media.picker'))">
        @csrf
        @if ($exists) @method('PUT') @else <input type="hidden" name="locale" value="{{ $article->locale }}"> @endif
        <input type="hidden" name="body" x-ref="input">

        <div class="nf-editor">
            <div class="nf-editor__canvas">
                <div class="nf-canvas">
                    <div x-data="{ headline: @js(old('headline', $article->headline)) }">
                    <label class="visually-hidden" for="f-headline">{{ __('content.editor.headline') }}</label>
                    <textarea id="f-headline" name="headline" class="nf-canvas__headline @error('headline') is-invalid @enderror" rows="1" maxlength="300" required
                              placeholder="{{ __('content.editor.headline_placeholder') }}" x-model="headline"
                              x-init="$nextTick(() => { $el.style.height = $el.scrollHeight + 'px' })" x-on:input="$el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'" @readonly(! $canEdit)>{{ old('headline', $article->headline) }}</textarea>
                    <div class="nf-canvas__count nf-num" :class="{ 'text-danger': headline.length > 90 }" x-text="`${headline.length} / 90`" aria-live="polite"></div>
                    @error('headline')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>

                    <label class="visually-hidden" for="f-standfirst">{{ __('content.editor.standfirst') }}</label>
                    <textarea id="f-standfirst" name="standfirst" class="nf-canvas__standfirst" rows="2" maxlength="1000"
                              placeholder="{{ __('content.editor.standfirst_placeholder') }}" @readonly(! $canEdit)>{{ old('standfirst', $article->standfirst) }}</textarea>

                    <label class="nf-canvas__label" for="f-key_points">{{ __('content.aids.key_points_label') }}</label>
                    <textarea id="f-key_points" name="key_points" class="nf-canvas__points" rows="{{ max(2, count($article->key_points ?? [])) }}" maxlength="1500" aria-describedby="f-key_points-help"
                              placeholder="{{ __('content.aids.key_points_placeholder') }}" @readonly(! $canEdit)>{{ old('key_points', implode(PHP_EOL, $article->key_points ?? [])) }}</textarea>
                    <p class="visually-hidden" id="f-key_points-help">{{ __('content.aids.key_points_help') }}</p>

                    <div class="nf-canvas__toolbar" role="toolbar" aria-label="{{ __('content.editor.body') }}" aria-controls="nf-body">
                        @foreach (['bold' => 'bold', 'italic' => 'italic', 'link' => 'link', 'heading2' => 'h-2', 'heading3' => 'h-3', 'bulletList' => 'list', 'orderedList' => 'list-numbers', 'blockquote' => 'quote'] as $command => $icon)
                            <button type="button" class="btn btn-icon btn-ghost-secondary" :class="{ active: active.{{ $command }} }" :aria-pressed="active.{{ $command }} ? 'true' : 'false'"
                                    x-on:click="run('{{ $command }}')" aria-label="{{ __('content.editor.toolbar.'.$command) }}" data-bs-toggle="tooltip" title="{{ __('content.editor.toolbar.'.$command) }}"><x-icon :name="$icon" /></button>
                        @endforeach
                        <span class="nf-canvas__toolbar-sep" aria-hidden="true"></span>
                        <div class="dropdown">
                            <button type="button" class="btn btn-ghost-secondary" data-bs-toggle="dropdown" aria-expanded="false"><x-icon name="plus" class="me-1" />{{ __('content.editor.toolbar.insert') }}</button>
                            <div class="dropdown-menu">
                                @foreach (['image', 'gallery', 'embed', 'pullquote', 'factbox', 'table', 'horizontalRule'] as $block)
                                    <button type="button" class="dropdown-item" x-on:click="insert('{{ $block }}')">{{ __('content.editor.blocks.'.$block) }}</button>
                                @endforeach
                            </div>
                        </div>
                        <span class="ms-auto d-flex gap-1">
                            <button type="button" class="btn btn-icon btn-ghost-secondary" x-on:click="run('undo')" aria-label="{{ __('content.editor.toolbar.undo') }}"><x-icon name="arrow-back-up" /></button>
                            <button type="button" class="btn btn-icon btn-ghost-secondary" x-on:click="run('redo')" aria-label="{{ __('content.editor.toolbar.redo') }}"><x-icon name="arrow-forward-up" /></button>
                        </span>
                    </div>

                    <div class="nf-canvas__link" x-show="link.open" x-cloak>
                        <label class="visually-hidden" for="nf-link">{{ __('content.editor.toolbar.link') }}</label>
                        <input id="nf-link" type="url" class="form-control form-control-sm" x-ref="linkInput" x-model="link.href" placeholder="{{ __('content.editor.link_placeholder') }}"
                               x-on:keydown.enter.prevent="applyLink()" x-on:keydown.escape.prevent="cancelLink()">
                        <button type="button" class="btn btn-sm btn-primary" x-on:click="applyLink()">{{ __('content.editor.link_apply') }}</button>
                        <button type="button" class="btn btn-sm btn-ghost-secondary" x-on:click="cancelLink()">{{ __('content.editor.link_cancel') }}</button>
                    </div>

                    <div class="nf-canvas__body-wrap">
                        <div x-ref="canvas" id="nf-body"></div>
                        <ul class="nf-slash dropdown-menu show" x-show="slash.open" x-cloak role="listbox" :style="`top: ${slash.top}px; left: ${slash.left}px`">
                            <template x-for="(item, index) in slash.items" :key="item.key">
                                <li><button type="button" class="dropdown-item" :class="{ active: index === slash.index }" role="option" :aria-selected="index === slash.index" x-on:mousedown.prevent="choose(item)" x-text="label(item.key)"></button></li>
                            </template>
                        </ul>
                    </div>
                    <div class="nf-canvas__status">
                        <span class="nf-num" x-text="@js(__('content.editor.words', ['count' => '__N__'])).replace('__N__', words)"></span>
                        <span x-show="dirty" x-cloak class="text-warning">· {{ __('content.editor.unsaved') }}</span>
                    </div>
                </div>
            </div>

            <aside class="nf-editor__panel" x-data="{ tab: 'publish' }" aria-label="{{ __('content.editor.tabs.publish') }}">
                <div class="nf-panel__actions">
                    @if ($canEdit)
                        <button type="submit" name="intent" value="save" class="btn" x-bind:disabled="$store.nfLock && $store.nfLock.blocked">{{ $published ? __('content.editor.update_published') : __('content.editor.save') }}</button>
                    @endif
                    @if ($canPublish && ! $published)
                        <button type="submit" name="intent" value="publish" class="btn btn-primary" x-bind:disabled="$store.nfLock && $store.nfLock.blocked">{{ __('content.editor.publish_now') }}</button>
                    @endif
                </div>

                <nav class="nav nav-underline nf-panel__tabs" role="tablist">
                    @foreach (array_values(array_filter(['publish', 'seo', $aids !== [] && $canEdit ? 'aids' : null, 'history'])) as $panel)
                        <button type="button" class="nav-link" role="tab" :class="{ active: tab === '{{ $panel }}' }" :aria-selected="tab === '{{ $panel }}'" x-on:click="tab = '{{ $panel }}'">{{ __('content.editor.tabs.'.$panel) }}</button>
                    @endforeach
                </nav>

                <div class="nf-panel__body" x-show="tab === 'publish'" role="tabpanel">
                    @error('publish')<div class="alert alert-warning small" role="alert">{{ $message }}</div>@enderror
                    @foreach ($panels as $extension)
                        {{ $user ? $extension->panel($article->id, $user) : '' }}
                    @endforeach
                    @if ($canPublish && ! $published)
                        <div class="nf-panel__group">
                            <x-form.field name="publish_at" type="datetime-local" :label="__('content.editor.publish_at')" :value="$article->status === \App\Modules\Content\Data\ArticleStatus::Scheduled ? $article->published_at?->timezone($timezone)->format('Y-m-d\TH:i') : null" class="nf-num" />
                            <x-form.switch name="is_embargo" :label="__('content.editor.embargo')" :checked="old('is_embargo', $article->is_embargo)" :help="__('content.editor.embargo_help')" />
                            <button type="submit" name="intent" value="schedule" class="btn w-100"><x-icon name="clock" class="me-1" />{{ __('content.editor.schedule') }}</button>
                        </div>
                    @endif
                    @if ($article->is_embargo && $publicMedia !== [])
                        <div class="alert alert-warning small" role="alert">{{ trans_choice('content.editor.embargo_public_media', count($publicMedia), ['count' => count($publicMedia)]) }}</div>
                    @endif
                    @if ($exists && $user && \App\Modules\Content\Support\ArticleRules::canUnpublish($user, $article))
                        <x-form.field name="unpublish_at" type="datetime-local" :label="__('content.editor.unpublish_at')" :value="$article->unpublish_at?->timezone($timezone)->format('Y-m-d\TH:i')" :help="__('content.editor.unpublish_at_help')" class="nf-num" />
                    @endif

                    <div x-data="{ genre: @js(old('genre', $article->genre->value)) }">
                        <x-form.field name="genre" type="select" :label="__('content.editor.genre')" x-model="genre">
                            @foreach ($genres as $genre)
                                <option value="{{ $genre->value }}" @selected(old('genre', $article->genre->value) === $genre->value)>{{ $genre->label() }}</option>
                            @endforeach
                        </x-form.field>
                        @include('content.articles.partials.genre-fields')
                    </div>

                    <x-form.field name="category_id" type="select" :label="__('content.editor.category')">
                        <option value="">{{ __('content.editor.no_category') }}</option>
                        @foreach ($categories as ['term' => $term, 'depth' => $depth])
                            <option value="{{ $term->id }}" @selected((string) old('category_id', $article->category_id) === (string) $term->id)>{{ str_repeat('— ', $depth) }}{{ $term->name }}</option>
                        @endforeach
                    </x-form.field>

                    <div class="mb-3">
                        <label class="form-label" for="f-author_ids">{{ __('content.editor.authors') }}</label>
                        <select id="f-author_ids" name="author_ids[]" class="form-select" multiple size="4" aria-describedby="f-author_ids-help">
                            @foreach ($authors as $author)
                                <option value="{{ $author->id }}" @selected(in_array($author->id, old('author_ids', $authorIds), false))>{{ $author->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text" id="f-author_ids-help">{{ __('content.editor.authors_help') }}</div>
                    </div>

                    <x-form.field name="tags" :label="__('content.editor.tags')" :value="$tags" :help="__('content.editor.tags_help')" />

                    @if ($topics !== [])
                        <div class="mb-3">
                            <label class="form-label" for="f-topic_ids">{{ __('content.editor.topics') }}</label>
                            <select id="f-topic_ids" name="topic_ids[]" class="form-select" multiple size="3">
                                @foreach ($topics as $topic)
                                    <option value="{{ $topic->id }}" @selected(in_array($topic->id, old('topic_ids', $topicIds), false))>{{ $topic->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="mb-3" x-data="nfImageField({ id: @js($article->lead_media_id), thumb: @js($article->lead_media_id ? route('admin.media.preview', [$article->lead_media_id, 'thumb']) : null) })">
                        <span class="form-label d-block" id="lead-label">{{ __('content.editor.lead_image') }}</span>
                        <input type="hidden" name="lead_media_id" :value="id ?? ''">
                        <template x-if="thumb"><img :src="thumb" alt="" class="nf-panel__thumb" width="240" height="240"></template>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm" x-on:click="pick()" aria-describedby="lead-label">{{ __('media.pick') }}</button>
                            <button type="button" class="btn btn-sm btn-ghost-danger" x-show="id" x-on:click="clear()">{{ __('media.remove') }}</button>
                        </div>
                    </div>

                    <x-form.switch name="is_premium" :label="__('content.editor.premium')" :checked="old('is_premium', $article->is_premium)" :help="__('content.editor.premium_help')" />

                    @include('content.articles.listen-status')

                    @if ($exists && ($translations->isNotEmpty() || $missingEditions !== []))
                        <div class="nf-panel__group">
                            <h3 class="h5">{{ __('content.editor.translations') }}</h3>
                            @foreach ($translations as $translation)
                                <div><a href="{{ route('admin.content.articles.edit', $translation) }}">{{ strtoupper($translation->locale) }} · {{ $translation->headline }}</a> <x-stage-badge :kind="$translation->status->stageKind()">{{ $translation->status->label() }}</x-stage-badge></div>
                            @endforeach
                            @foreach ($missingEditions as $edition)
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <button type="submit" form="translate-{{ $edition }}" class="btn btn-sm">{{ __('content.editor.translate_to', ['edition' => strtoupper($edition)]) }}</button>
                                    @if ($canAiTranslate)
                                        <button type="submit" form="translate-ai-{{ $edition }}" class="btn btn-sm"><x-icon name="nf-ai" class="me-1" />{{ __('content.translate_ai.button', ['edition' => strtoupper($edition)]) }}</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($exists && $article->status !== \App\Modules\Content\Data\ArticleStatus::Draft && $article->status !== \App\Modules\Content\Data\ArticleStatus::Unpublished && $user && \App\Modules\Content\Support\ArticleRules::canUnpublish($user, $article))
                        <button type="submit" form="unpublish-form" class="btn btn-ghost-danger w-100 mt-2">{{ $published ? __('content.editor.unpublish') : __('content.editor.unschedule') }}</button>
                    @endif
                    @if ($exists && $user && \App\Modules\Content\Support\ArticleRules::canTakeDown($user, $article))
                        @include('content.legal.takedown-form')
                    @endif
                </div>

                <div class="nf-panel__body" x-show="tab === 'seo'" x-cloak role="tabpanel">
                    @if ($aiSuggest && $canEdit)
                        <section class="nf-ai-suggest" aria-labelledby="ai-suggest-title" x-data="nfAiSuggest({ url: @js(route('admin.content.articles.suggest', $article)), failed: @js(__('content.ai.failed')) })">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <h3 class="h5 mb-0" id="ai-suggest-title"><x-icon name="nf-ai" class="me-1" />{{ __('content.ai.title') }}</h3>
                                <button type="button" class="btn btn-sm" x-on:click="ask()" :disabled="busy" :aria-busy="busy ? 'true' : 'false'">
                                    <span x-show="!busy" x-text="proposals ? @js(__('content.ai.again')) : @js(__('content.ai.suggest'))">{{ __('content.ai.suggest') }}</span>
                                    <span x-show="busy" x-cloak>{{ __('content.ai.suggesting') }}</span>
                                </button>
                            </div>
                            <p class="form-text mb-0">{{ __('content.ai.intro') }}</p>
                            <p class="text-danger small mt-2 mb-0" x-show="error" x-text="error" role="alert" x-cloak></p>
                            <p class="text-secondary small mt-2 mb-0" x-show="demo" x-cloak>{{ __('content.ai.demo') }}</p>
                            <div aria-live="polite">
                                <template x-if="proposals">
                                    <div>
                                        @foreach (\App\Modules\Content\Ai\SeoFields::FIELDS as $field => $limits)
                                            <div class="nf-ai-suggest__group" x-show="(proposals['{{ $field }}'] ?? []).length">
                                                <h4 class="nf-ai-suggest__field">{{ __('content.ai.fields.'.$field) }}</h4>
                                                <ul class="nf-ai-suggest__list">
                                                    <template x-for="text in (proposals['{{ $field }}'] ?? [])" :key="text">
                                                        <li class="nf-ai-suggest__item">
                                                            <span class="nf-ai-suggest__text" x-text="text"></span>
                                                            <button type="button" class="btn btn-sm" x-on:click="use('{{ $field }}', text)" :class="{ 'btn-primary': chosen['{{ $field }}'] === text }"
                                                                    :aria-pressed="chosen['{{ $field }}'] === text ? 'true' : 'false'"
                                                                    x-text="chosen['{{ $field }}'] === text ? @js(__('content.ai.used')) : @js(__('content.ai.use'))"></button>
                                                        </li>
                                                    </template>
                                                </ul>
                                                <input type="hidden" name="ai_assist[{{ $field }}]" :value="tokens['{{ $field }}'] ?? ''" :disabled="!tokens['{{ $field }}']">
                                            </div>
                                        @endforeach
                                    </div>
                                </template>
                            </div>
                        </section>
                    @endif
                    <x-form.field name="slug" :label="__('content.editor.slug')" :value="old('slug', $article->slug)" prefix="/" class="font-monospace" :help="__('content.editor.slug_help')" />
                    <x-form.field name="seo_title" :label="__('content.editor.seo_title')" :value="$article->seo_title" maxlength="70" :help="__('content.editor.seo_title_help')" />
                    <x-form.field name="seo_description" type="textarea" rows="3" :label="__('content.editor.seo_description')" :value="$article->seo_description" maxlength="170" :help="__('content.editor.seo_description_help')" />
                    <x-form.field name="subheadline" :label="__('content.editor.subheadline')" :value="$article->subheadline" maxlength="300" />
                    <x-form.field name="social_title" :label="__('content.editor.social_title')" :value="$article->social_title" maxlength="120" />
                    <x-form.field name="social_description" type="textarea" rows="2" :label="__('content.editor.social_description')" :value="$article->social_description" maxlength="300" />
                    @php($mediaTopics = resolve(\App\Modules\Taxonomy\Contracts\MediaTopics::class))
                    <fieldset class="mb-3" aria-describedby="f-media-topics-help">
                        <legend class="form-label">{{ __('taxonomy.media_topics') }}</legend>
                        @for ($i = 0; $i < 3; $i++)
                            @php($invalid = $errors->has('media_topics.'.$i))
                            <label class="visually-hidden" for="f-media-topic-{{ $i }}">{{ __('content.editor.media_topic_n', ['n' => $i + 1]) }}</label>
                            <input id="f-media-topic-{{ $i }}" name="media_topics[{{ $i }}]" @class(['form-control', 'mb-2', 'is-invalid' => $invalid]) list="media-topics" autocomplete="off"
                                   value="{{ old('media_topics.'.$i, $mediaTopics->display($article->media_topics[$i] ?? null)) }}" @if ($invalid) aria-invalid="true" aria-describedby="f-media-topic-{{ $i }}-error" @endif>
                            @if ($invalid)<div class="invalid-feedback mb-2" id="f-media-topic-{{ $i }}-error">{{ $errors->first('media_topics.'.$i) }}</div>@endif
                        @endfor
                        <div class="form-text" id="f-media-topics-help">{{ __('taxonomy.media_topics_help') }}</div>
                        <x-media-topic-list />
                    </fieldset>

                    @if ($aiAssists !== [])
                        <section class="nf-panel__group" aria-labelledby="ai-assisted-title">
                            <h3 class="h5" id="ai-assisted-title"><x-icon name="nf-ai" class="me-1" />{{ __('content.ai.assisted') }}</h3>
                            <ul class="list-unstyled small text-secondary mb-0">
                                @foreach ($aiAssists as $assist)
                                    <li>{{ __('content.ai.assisted_line', ['field' => __('content.ai.fields.'.$assist->field), 'feature' => $assist->featureLabel, 'model' => $assist->model, 'name' => $assist->reviewerName ?? __('content.ai.nobody'), 'date' => $assist->at->timezone($timezone)->translatedFormat('j M Y, H:i')]) }}</li>
                                @endforeach
                            </ul>
                        </section>
                    @endif
                </div>

                @if ($aids !== [] && $canEdit)
                    <div class="nf-panel__body" x-show="tab === 'aids'" x-cloak role="tabpanel">
                        @include('content.articles.aids')
                    </div>
                @endif

                <div class="nf-panel__body" x-show="tab === 'history'" x-cloak role="tabpanel">
                    @if ($exists && $published)
                        <section class="nf-panel__group" aria-labelledby="updates-title">
                            <h3 class="h5" id="updates-title">{{ __('content.updates.title') }}</h3>
                            <p class="small text-secondary">{{ __('content.updates.intro') }}</p>
                            @forelse ($updates as $update)
                                <div class="nf-box--correction small mb-2">
                                    <strong>{{ $update->kind->label() }} · {{ $update->published_at->timezone($timezone)->translatedFormat('j M, H:i') }}</strong>
                                    <div>{{ $update->note }}</div>
                                </div>
                            @empty
                                <p class="small text-secondary">{{ __('content.updates.none') }}</p>
                            @endforelse
                        </section>
                    @endif

                    <section aria-labelledby="revisions-title">
                        <h3 class="h5" id="revisions-title">{{ __('content.revisions.title') }}</h3>
                        <ol class="list-unstyled nf-revisions">
                            @forelse ($revisions as $revision)
                                <li>
                                    <div class="small">{{ __('content.revisions.by', ['name' => $revision->user?->name ?? '—', 'date' => $revision->created_at->timezone($timezone)->translatedFormat('j M, H:i')]) }}</div>
                                    @if ($revision->summary)<div class="small fw-medium">{{ $revision->summary }}</div>@endif
                                    <a href="{{ route('admin.content.articles.diff', [$article, $revision]) }}" class="btn btn-link btn-sm p-0 me-2">{{ __('content.revisions.changes') }}</a>
                                    @if (! $loop->first && $canEdit)
                                        <button type="submit" form="restore-{{ $revision->id }}" class="btn btn-link btn-sm p-0">{{ __('content.revisions.restore') }}</button>
                                    @endif
                                </li>
                            @empty
                                <li class="small text-secondary">{{ __('content.revisions.none') }}</li>
                            @endforelse
                        </ol>
                    </section>
                </div>
            </aside>
        </div>
    </form>

    {{-- Forms the panel's buttons submit; outside the editor form so they do not save it. --}}
    @foreach ($panels as $extension)
        {{ $user ? $extension->forms($article->id, $user) : '' }}
    @endforeach
    @if ($exists)
        @if ($published && $user && \App\Modules\Content\Support\ArticleRules::canCorrect($user))
            <section class="card mt-3" aria-labelledby="correct-title">
                <div class="card-header"><h2 class="card-title" id="correct-title">{{ __('content.updates.title') }}</h2></div>
                <form method="POST" action="{{ route('admin.content.articles.correct', $article) }}" class="card-body" novalidate>
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <x-form.field name="kind" type="select" :label="__('content.updates.kind')">
                                @foreach ($updateKinds as $kind)<option value="{{ $kind->value }}">{{ $kind->label() }}</option>@endforeach
                            </x-form.field>
                        </div>
                        <div class="col-md-9">
                            <x-form.field name="note" type="textarea" rows="2" :label="__('content.updates.note')" :help="__('content.updates.note_help')" required />
                        </div>
                    </div>
                    <button type="submit" class="btn">{{ __('content.updates.add') }}</button>
                </form>
            </section>
        @endif
        <form method="POST" action="{{ route('admin.content.articles.unpublish', $article) }}" id="unpublish-form" class="d-none" data-confirm="{{ __('content.editor.confirm_unpublish') }}" data-confirm-button="{{ $published ? __('content.editor.unpublish') : __('content.editor.unschedule') }}">@csrf</form>
        @foreach ($missingEditions as $edition)
            <form method="POST" action="{{ route('admin.content.articles.translate', $article) }}" id="translate-{{ $edition }}" class="d-none">@csrf<input type="hidden" name="locale" value="{{ $edition }}"></form>
            <form method="POST" action="{{ route('admin.content.articles.translate', $article) }}" id="translate-ai-{{ $edition }}" class="d-none">@csrf<input type="hidden" name="locale" value="{{ $edition }}"><input type="hidden" name="ai" value="1"></form>
        @endforeach
        @foreach ($revisions as $revision)
            <form method="POST" action="{{ route('admin.content.articles.restore', [$article, $revision]) }}" id="restore-{{ $revision->id }}" class="d-none" data-confirm="{{ __('content.revisions.confirm_restore', ['date' => $revision->created_at->timezone($timezone)->translatedFormat('j M, H:i')]) }}" data-confirm-button="{{ __('content.revisions.restore') }}">@csrf</form>
        @endforeach
        @if ($user && \App\Modules\Content\Support\ArticleRules::canTakeDown($user, $article))
            <form method="POST" action="{{ route('admin.content.articles.takedown', $article) }}" id="takedown-form" class="d-none" data-confirm="{{ __('content.takedown.confirm') }}" data-confirm-button="{{ __('content.takedown.submit') }}">@csrf</form>
        @endif
        @if ($article->first_published_at === null && $canEdit)
            <div class="mt-3 text-end">
                <x-delete-button :action="route('admin.content.articles.destroy', $article)" :name="$heading" :question="__('content.articles.confirm_delete', ['headline' => $heading])" :confirm="__('content.articles.delete')" />
            </div>
        @endif
    @endif

    @include('content.partials.media-picker')
</x-layouts.admin>
