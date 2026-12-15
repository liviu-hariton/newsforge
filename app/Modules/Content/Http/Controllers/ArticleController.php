<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Controllers;

use App\Models\User;
use App\Modules\Ai\Contracts\AiDisclosures;
use App\Modules\Ai\Contracts\Assistant;
use App\Modules\Content\Actions\AddArticleUpdate;
use App\Modules\Content\Actions\CreateTranslation;
use App\Modules\Content\Actions\PublishArticle;
use App\Modules\Content\Actions\RecordRevision;
use App\Modules\Content\Actions\RestoreRevision;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Actions\StartAiTranslation;
use App\Modules\Content\Actions\TranslateArticle;
use App\Modules\Content\Actions\UnpublishArticle;
use App\Modules\Content\Ai\SeoFields;
use App\Modules\Content\Ai\Translation;
use App\Modules\Content\Body\Document;
use App\Modules\Content\Contracts\EditLock;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\Content\Contracts\PublishGate;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\Genre;
use App\Modules\Content\Data\UpdateKind;
use App\Modules\Content\Http\Requests\ArticleRequest;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleAudio;
use App\Modules\Content\Models\ArticleRevision;
use App\Modules\Content\Models\ArticleTranslation;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Support\ArticleRules;
use App\Modules\Content\Support\EditingAids;
use App\Modules\Content\Support\Narration;
use App\Modules\Content\Support\TextDiff;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;

final class ArticleController
{
    public function index(Request $request, Terms $terms, Editions $editions): View
    {
        $user = $this->user($request);
        $search = $request->string('q')->trim()->value();
        $status = ArticleStatus::tryFrom($request->string('status')->value());
        $genre = Genre::tryFrom($request->string('genre')->value());
        $category = $request->filled('category') ? $request->integer('category') : null;
        $locale = $request->filled('locale') && $editions->isEnabled($request->string('locale')->value()) ? $request->string('locale')->value() : null;
        $mine = $request->boolean('mine') || ! $user->can('content.edit_any');

        $articles = Article::query()->with(['authors', 'creator'])
            ->when($search !== '', static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q->where('headline', 'ILIKE', '%'.$search.'%')->orWhere('slug', 'ILIKE', '%'.$search.'%')))
            ->when($status instanceof ArticleStatus, static fn (Builder $q): Builder => $q->where('status', $status))
            ->when($genre instanceof Genre, static fn (Builder $q): Builder => $q->where('genre', $genre))
            ->when($category !== null, static fn (Builder $q): Builder => $q->whereIn('category_id', $terms->categoryWithDescendants((int) $category)))
            ->when($locale !== null, static fn (Builder $q): Builder => $q->where('locale', $locale))
            ->when($mine, static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q->where('created_by', $user->id)
                ->orWhereHas('authors', static fn (Builder $a): Builder => $a->where('user_id', $user->id))))
            ->latest('updated_at')
            ->paginate(min(100, max(10, $request->integer('per_page', 25))))->withQueryString();

        $categoryIds = array_values(array_unique(array_filter($articles->getCollection()->map(static fn (Article $a): ?int => $a->category_id)->all())));
        $categoryNames = [];

        foreach ($terms->many(Terms::CATEGORY, $categoryIds) as $term) {
            $categoryNames[$term->id] = $term->name;
        }

        return view('content.articles.index', [
            'articles' => $articles,
            'search' => $search,
            'status' => $status,
            'genre' => $genre,
            'category' => $category,
            'locale' => $locale,
            'mine' => $mine,
            'categories' => $terms->categoryTree(),
            'categoryNames' => $categoryNames,
            'editions' => $editions->enabled(),
        ]);
    }

    public function create(Request $request, Editions $editions): View
    {
        $user = $this->user($request);
        $locale = $editions->isEnabled($request->string('locale')->value()) ? $request->string('locale')->value() : $editions->default();
        $article = new Article(['genre' => Genre::News, 'status' => ArticleStatus::Draft, 'locale' => $locale, 'headline' => '', 'slug' => '']);

        return $this->editor($article, [Author::query()->where('user_id', $user->id)->value('id')]);
    }

    public function store(ArticleRequest $request, SaveArticle $save): RedirectResponse
    {
        $data = $request->article();

        if ($data['author_ids'] === []) {
            $own = Author::query()->where('user_id', $this->user($request)->id)->value('id');
            $data['author_ids'] = is_numeric($own) ? [(int) $own] : [];
        }

        $article = $save->handle(new Article, $data, $this->user($request)->id);

        return $this->afterSave($request, $article, __('content.articles.created'));
    }

    public function edit(Request $request, Article $article): View
    {
        abort_unless(ArticleRules::canEdit($this->user($request), $article) || ArticleRules::canCorrect($this->user($request)), 403);
        $run = ArticleTranslation::query()->where('article_id', $article->id)->latest('id')->first();

        // AI is still translating this draft: a page that opens the editor when it is done.
        if ($run instanceof ArticleTranslation && $run->isWorking()) {
            return view('content.articles.translating', ['article' => $article]);
        }

        return $this->editor($article);
    }

    public function update(ArticleRequest $request, SaveArticle $save, Article $article): RedirectResponse
    {
        abort_unless(ArticleRules::canEdit($this->user($request), $article), 403);

        // Someone else holds the editing lock: their work must not be overwritten.
        $holder = resolve(EditLock::class)->holder($article->id);

        if ($holder !== null && $holder['id'] !== $this->user($request)->id) {
            return back()->withInput()->withErrors(['lock' => __('content.editor.locked_by', ['name' => $holder['name']])]);
        }

        $save->handle($article, $request->article(), $this->user($request)->id);
        $this->recordAiAssists($request, $article);

        return $this->afterSave($request, $article, __('content.articles.saved'));
    }

    public function unpublish(Request $request, UnpublishArticle $unpublish, Article $article): RedirectResponse
    {
        abort_unless(ArticleRules::canUnpublish($this->user($request), $article), 403);
        $wasLive = $article->isPublished();
        $unpublish->handle($article, $this->user($request)->id);

        return to_route('admin.content.articles.edit', $article)->with('status', $wasLive ? __('content.articles.unpublished') : __('content.articles.unscheduled'));
    }

    public function correct(Request $request, AddArticleUpdate $add, Article $article): RedirectResponse
    {
        abort_unless(ArticleRules::canCorrect($this->user($request)) && $article->legal_hold_at === null, 403);
        $request->validate([
            'kind' => ['required', Rule::enum(UpdateKind::class)],
            'note' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $add->handle($article, UpdateKind::from($request->string('kind')->value()), $request->string('note')->value(), $this->user($request)->id);

        return to_route('admin.content.articles.edit', $article)->with('status', __('content.updates.added'));
    }

    public function restore(Request $request, RestoreRevision $restore, Article $article, ArticleRevision $revision): RedirectResponse
    {
        abort_unless(ArticleRules::canEdit($this->user($request), $article) && $revision->article_id === $article->id, 403);
        $restore->handle($article, $revision, $this->user($request)->id);

        return to_route('admin.content.articles.edit', $article)->with('status', __('content.revisions.restored', ['date' => $revision->created_at->translatedFormat('j M Y, H:i')]));
    }

    /**
     * What a save changed: the revision against the one before it, or
     * against the current version (?against=current).
     */
    public function diff(Request $request, Article $article, ArticleRevision $revision): View
    {
        $user = $this->user($request);
        abort_unless($revision->article_id === $article->id && (ArticleRules::canEdit($user, $article) || ArticleRules::canCorrect($user)), 403);

        $current = $request->string('against')->value() === 'current';
        $before = $current ? $revision : ArticleRevision::query()->where('article_id', $article->id)->where('id', '<', $revision->id)->latest('id')->first();
        $after = $current ? ['snapshot' => RecordRevision::snapshot($article)] : $revision;
        $old = $before instanceof ArticleRevision ? $before->snapshot : [];
        $new = is_array($after) ? $after['snapshot'] : $after->snapshot;
        $text = static fn (array $snapshot, string $field): string => is_string($snapshot[$field] ?? null) ? $snapshot[$field] : '';
        $body = static fn (array $snapshot): string => Document::text(is_array($snapshot['body'] ?? null) ? $snapshot['body'] : null);
        $other = [];

        foreach (['slug', 'genre', 'category_id', 'lead_media_id', 'is_premium', 'seo_title', 'seo_description', 'social_title', 'social_description', 'author_ids', 'tag_ids', 'topic_ids', 'genre_data'] as $field) {
            if (($old[$field] ?? null) !== ($new[$field] ?? null)) {
                $other[] = $field;
            }
        }

        return view('content.articles.diff', [
            'article' => $article,
            'revision' => $revision,
            'before' => $before,
            'current' => $current,
            'fields' => array_filter([
                'headline' => TextDiff::changed($text($old, 'headline'), $text($new, 'headline')) ? TextDiff::words($text($old, 'headline'), $text($new, 'headline')) : null,
                'subheadline' => TextDiff::changed($text($old, 'subheadline'), $text($new, 'subheadline')) ? TextDiff::words($text($old, 'subheadline'), $text($new, 'subheadline')) : null,
                'standfirst' => TextDiff::changed($text($old, 'standfirst'), $text($new, 'standfirst')) ? TextDiff::words($text($old, 'standfirst'), $text($new, 'standfirst')) : null,
            ]),
            'body' => TextDiff::paragraphs($body($old), $body($new)),
            'bodyChanged' => TextDiff::changed($body($old), $body($new)),
            'other' => $other,
            'canRestore' => ArticleRules::canEdit($user, $article),
        ]);
    }

    public function translate(Request $request, CreateTranslation $translate, Editions $editions, Article $article): RedirectResponse
    {
        // Translating copies the story's text: only someone who may edit it may start one.
        abort_unless(ArticleRules::canEdit($this->user($request), $article), 403);
        $request->validate(['locale' => ['required', Rule::in($editions->enabled())]]);

        if ($request->boolean('ai') && resolve(Assistant::class)->available(Translation::KEY)) {
            $copy = resolve(StartAiTranslation::class)->handle($article, $request->string('locale')->value(), $this->user($request)->id);

            return to_route('admin.content.articles.edit', $copy)->with('status', __('content.translate_ai.started'));
        }

        $copy = $translate->handle($article, $request->string('locale')->value(), $this->user($request)->id);

        return to_route('admin.content.articles.edit', $copy)->with('status', __('content.translations.created'));
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        abort_unless(ArticleRules::canEdit($this->user($request), $article) && $article->first_published_at === null, 403);
        $article->delete();

        return to_route('admin.content.articles.index')->with('status', __('content.articles.deleted', ['headline' => $article->headline]));
    }

    /**
     * Saving, then publishing, scheduling or just staying in the editor,
     * depending on the button pressed.
     */
    private function afterSave(Request $request, Article $article, string $message): RedirectResponse
    {
        $intent = $request->string('intent')->value();
        $user = $this->user($request);

        if (in_array($intent, ['publish', 'schedule'], true)) {
            abort_unless(ArticleRules::canPublish($user, $article), 403);

            // The desk's workflow may hold it back (sign-offs missing); the story itself is saved.
            $refusal = resolve(PublishGate::class)->refusal($user, $article->id);

            if ($refusal !== null) {
                return to_route('admin.content.articles.edit', $article)->with('status', $message)->withErrors(['publish' => $refusal]);
            }

            $at = $intent === 'schedule' && $request->filled('publish_at') ? CarbonImmutable::parse($request->string('publish_at')->value(), config()->string('app.timezone')) : null;
            resolve(PublishArticle::class)->handle($article, $at, $user->id);
            $message = $article->status === ArticleStatus::Scheduled
                ? __('content.articles.scheduled', ['date' => $article->published_at?->timezone(config()->string('app.timezone'))->translatedFormat('j M Y, H:i')])
                : __('content.articles.published');
        }

        return to_route('admin.content.articles.edit', $article)->with('status', $message);
    }

    /** @param list<int|null|mixed> $defaultAuthors */
    private function editor(Article $article, array $defaultAuthors = []): View
    {
        $terms = resolve(Terms::class);
        $slugs = resolve(SlugRegistry::class);
        $editions = resolve(Editions::class);
        $exists = $article->exists;
        $translations = $exists ? Article::query()->where('translation_group', $article->translation_group)->whereKeyNot($article->id)->get(['id', 'locale', 'headline', 'status']) : new EloquentCollection;

        return view('content.articles.edit', [
            'article' => $article,
            'genres' => Genre::cases(),
            'categories' => $terms->categoryTree($article->locale),
            'topics' => $terms->topics($article->locale),
            'authors' => Author::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'authorIds' => $exists ? $article->authorIds() : array_values(array_filter(array_map(static fn (mixed $id): ?int => is_numeric($id) ? (int) $id : null, $defaultAuthors))),
            'tags' => $exists ? implode(', ', array_map(static fn (TermData $term): string => $term->name, $terms->many(Terms::TAG, $article->tagIds(), $article->locale))) : '',
            'topicIds' => $exists ? $article->topicIds() : [],
            'revisions' => $exists ? $article->revisions()->with('user')->limit(30)->get() : collect(),
            'updates' => $exists ? $article->updates()->get() : collect(),
            'translations' => $translations,
            'missingEditions' => array_values(array_diff($editions->enabled(), [$article->locale, ...$translations->map(static fn (Article $t): string => $t->locale)->all()])),
            'url' => $exists ? $slugs->url(Article::TYPE, $article->id, $article->locale) : null,
            'updateKinds' => UpdateKind::cases(),
            'panels' => $exists && auth()->user() instanceof User ? resolve(EditorPanels::class)->all() : [],
            // An embargoed story's images that are already public: anyone with the address could see them early.
            'publicMedia' => $exists && $article->is_embargo ? $this->publicMedia($article) : [],
            // AI proposes, the editor decides (PLAN › AI features); what AI helped write is recorded per field.
            'aiSuggest' => $exists && resolve(Assistant::class)->available(SeoFields::KEY),
            'aiAssists' => $exists ? resolve(AiDisclosures::class)->for(Article::TYPE, $article->id) : [],
            'aids' => $exists ? resolve(EditingAids::class)->available() : [],
            'narration' => $exists ? $this->narration($article) : null,
            'canAiTranslate' => $exists && auth()->user() instanceof User && ArticleRules::canEdit(auth()->user(), $article) && resolve(Assistant::class)->available(Translation::KEY),
            'aiTranslation' => $aiTranslation = $exists ? ArticleTranslation::query()->where('article_id', $article->id)->latest('id')->first() : null,
            'aiSource' => $aiTranslation instanceof ArticleTranslation && $aiTranslation->source_id !== null ? Article::query()->find($aiTranslation->source_id) : null,
        ]);
    }

    /** @return list<int> */
    private function publicMedia(Article $article): array
    {
        $ids = array_values(array_unique(array_filter([$article->lead_media_id, ...Document::mediaIds($article->body)])));

        return array_values(array_diff($ids, resolve(MediaLibrary::class)->privateAmong($ids)));
    }

    /**
     * AI Act Art. 50: a field saved with a suggestion the editor picked is recorded as AI-assisted, reviewed by
     * whoever saved it. A field left empty is not.
     */
    private function recordAiAssists(Request $request, Article $article): void
    {
        $tokens = [];
        $sent = $request->input('ai_assist', []);

        foreach (is_array($sent) ? $sent : [] as $field => $token) {
            if (! is_string($field) || ! is_string($token) || ! in_array($field, [...array_keys(SeoFields::FIELDS), ...EditingAids::fields(), ...TranslateArticle::FIELDS], true)) {
                continue;
            }

            $value = $article->getAttribute($field);

            if ((is_string($value) && trim($value) !== '') || (is_array($value) && $value !== [])) {
                $tokens[$field] = $token;
            }
        }

        if ($tokens === []) {
            return;
        }

        $recorded = resolve(AiDisclosures::class)->record(Article::TYPE, $article->id, $tokens, $this->user($request)->id);

        // An AI translation is reviewed once: its first save records the editor, and the notice goes.
        if (in_array('body', $recorded, true)) {
            ArticleTranslation::query()->where('article_id', $article->id)->where('status', ArticleTranslation::DONE)->whereNull('reviewed_at')
                ->update(['reviewed_by' => $this->user($request)->id, 'reviewed_at' => now()]);
        }
    }

    /**
     * The story's "Listen to this story" audio, for the Publish tab: null when it has none and none is coming.
     *
     * @return array{state: string, model: string, size: string, url: string, reason: string}|null
     */
    private function narration(Article $article): ?array
    {
        $audio = ArticleAudio::query()->where('article_id', $article->id)->first();

        if (! $audio instanceof ArticleAudio || ! $article->isPublished()) {
            return null;
        }

        $state = $audio->matches(Narration::hash($article)) ? 'ready' : ($audio->status === ArticleAudio::FAILED && $audio->text_hash === Narration::hash($article) ? 'failed' : 'stale');

        return ['state' => $state, 'model' => (string) $audio->model, 'size' => Number::fileSize($audio->bytes), 'url' => route('content.audio', $article->id), 'reason' => (string) $audio->reason];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
