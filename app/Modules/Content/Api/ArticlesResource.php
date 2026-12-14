<?php

declare(strict_types=1);

namespace App\Modules\Content\Api;

use App\Enums\Permission;
use App\Modules\Api\Contracts\ApiResource;
use App\Modules\Api\Data\ApiCaller;
use App\Modules\Api\Data\ApiPage;
use App\Modules\Api\Data\ApiQuery;
use App\Modules\Api\Data\ApiRefusal;
use App\Modules\Api\Data\Field;
use App\Modules\Api\Data\ResourceSpec;
use App\Modules\Content\Actions\SaveArticle;
use App\Modules\Content\Body\HtmlImport;
use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Contracts\EditLock;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\Genre;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleUpdate;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Support\ArticleRules;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Data\ArticleAccess;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Stories. Reads give live stories only (published, their time come), their
 * text through the access policy: a members-only story gives its teaser
 * unless the key has articles:full_text. Writes make and change drafts, as
 * the key's creator, with the newsroom's rules: a published story changes in
 * the newsroom (as a correction or an update), never through the API, and
 * publishing goes through the desk's workflow.
 */
final readonly class ArticlesResource implements ApiResource
{
    public function __construct(
        private Renderer $renderer,
        private AccessPolicy $access,
        private SlugRegistry $slugs,
        private Terms $terms,
        private Editions $editions,
        private ApiImage $images,
        private SaveArticle $save,
        private EditLock $locks,
    ) {}

    public function spec(): ResourceSpec
    {
        $editions = $this->editions->enabled();
        $genres = Genre::values();

        return new ResourceSpec(
            key: 'articles',
            fields: [
                Field::make('id', 'integer')->example(1042),
                Field::make('locale', 'enum')->enum($editions)->writable()->example($this->editions->default()),
                Field::make('status', 'enum')->enum(['draft', 'scheduled', 'published']),
                Field::make('url', 'string')->nullable(),
                Field::make('headline', 'string')->writable(required: true)->max(300)->example('Apa caldă revine în cartierul Neptun'),
                Field::make('subheadline', 'string')->writable()->nullable()->max(300),
                Field::make('standfirst', 'text')->writable()->nullable()->max(1000)->example('Locuitorii au din nou apă caldă după trei zile.'),
                Field::make('body_html', 'text')->writable()->nullable()->max(500_000)->example('<p>Furnizorul a reluat livrarea…</p>'),
                Field::make('full_text', 'boolean'),
                Field::make('genre', 'enum')->enum($genres)->writable()->example('news'),
                Field::make('category_id', 'integer')->writable()->nullable()->rules(['exists:categories,id']),
                Field::make('tags', 'strings')->writable()->max(30)->example(['apă', 'primărie']),
                Field::make('tag_ids', 'integers'),
                Field::make('topic_ids', 'integers')->writable()->max(20)->rules(['distinct']),
                Field::make('media_topics', 'strings')->example(['medtop:20000574']),
                Field::make('author_ids', 'integers')->writable()->max(10)->rules(['distinct']),
                Field::make('authors', 'objects'),
                Field::make('lead_media_id', 'integer')->writable()->nullable()->rules(['exists:media_items,id']),
                Field::make('lead_image', 'object')->nullable(),
                Field::make('is_premium', 'boolean')->writable()->example(false),
                Field::make('seo_title', 'string')->writable()->nullable()->max(70),
                Field::make('seo_description', 'string')->writable()->nullable()->max(170),
                Field::make('word_count', 'integer'),
                Field::make('read_minutes', 'integer'),
                Field::make('updates', 'objects'),
                Field::make('published_at', 'datetime')->nullable(),
                Field::make('modified_at', 'datetime')->nullable(),
                Field::make('updated_at', 'datetime'),
            ],
            filters: [
                Field::make('locale', 'enum')->enum($editions),
                Field::make('category', 'integer'),
                Field::make('tag', 'integer'),
                Field::make('topic', 'integer'),
                Field::make('author', 'integer'),
                Field::make('genre', 'enum')->enum($genres),
                Field::make('published_since', 'datetime'),
                Field::make('updated_since', 'datetime'),
            ],
            operations: ['list', 'show', 'create', 'update'],
            sorts: ['-published_at', 'published_at', '-updated_at', 'updated_at'],
            scopes: ['full_text'],
            order: 10,
        );
    }

    public function list(ApiQuery $query, ApiCaller $caller): ApiPage
    {
        $category = $query->filter('category');
        $categoryId = is_numeric($category) ? (int) $category : null;
        $since = static fn (mixed $value): ?CarbonImmutable => is_string($value) ? CarbonImmutable::parse($value) : null;

        $builder = Article::query()->live()
            ->when($query->filter('locale'), static fn (Builder $q, mixed $locale): Builder => $q->where('locale', $locale))
            ->when($categoryId !== null, fn (Builder $q): Builder => $q->whereIn('category_id', $this->terms->categoryWithDescendants((int) $categoryId)))
            ->when($query->filter('tag'), static fn (Builder $q, mixed $tag): Builder => $q->whereExists(static fn (QueryBuilder $s): QueryBuilder => $s->from('article_tag')->whereColumn('article_tag.article_id', 'articles.id')->where('tag_id', $tag)))
            ->when($query->filter('topic'), static fn (Builder $q, mixed $topic): Builder => $q->whereExists(static fn (QueryBuilder $s): QueryBuilder => $s->from('article_topic')->whereColumn('article_topic.article_id', 'articles.id')->where('topic_id', $topic)))
            ->when($query->filter('author'), static fn (Builder $q, mixed $author): Builder => $q->whereHas('authors', static fn (Builder $a): Builder => $a->whereKey($author)))
            ->when($query->filter('genre'), static fn (Builder $q, mixed $genre): Builder => $q->where('genre', $genre))
            ->when($since($query->filter('published_since')), static fn (Builder $q, CarbonImmutable $at): Builder => $q->where('published_at', '>=', $at))
            ->when($since($query->filter('updated_since')), static fn (Builder $q, CarbonImmutable $at): Builder => $q->where('updated_at', '>=', $at));

        $total = (clone $builder)->count();
        [$column, $direction] = $query->order();
        $articles = $builder->with(['authors', 'updates'])->orderBy($column, $direction)->orderBy('id', $direction)
            ->offset($query->offset())->limit($query->perPage)->get();

        return new ApiPage(array_values($articles->map(fn (Article $a): array => $this->record($a, $caller, false))->all()), $total);
    }

    public function show(string $id, ApiCaller $caller): ?array
    {
        $article = Article::query()->live()->with(['authors', 'updates'])->find((int) $id);

        return $article instanceof Article ? $this->record($article, $caller, false) : null;
    }

    public function create(array $data, ApiCaller $caller): array
    {
        if (! $caller->permits(Permission::ContentCreate->value)) {
            throw ApiRefusal::forbidden();
        }

        $locale = is_string($data['locale'] ?? null) ? $data['locale'] : $this->editions->default();
        $authors = $this->ints($data['author_ids'] ?? []);

        if ($authors === []) {
            // As in the newsroom: a story someone writes is theirs, when they have an author profile.
            $own = Author::query()->where('user_id', $caller->user->id)->value('id');
            $authors = is_numeric($own) ? [(int) $own] : [];
        }

        $article = $this->save->handle(new Article, [
            ...$this->fields($data),
            'headline' => is_string($data['headline'] ?? null) ? trim($data['headline']) : '',
            'genre' => is_string($data['genre'] ?? null) ? $data['genre'] : Genre::News->value,
            'author_ids' => $authors,
            'locale' => $locale,
        ], $caller->user->id);

        return $this->record($article->load(['authors', 'updates']), $caller, true);
    }

    public function update(string $id, array $data, ApiCaller $caller): ?array
    {
        $article = Article::query()->with('authors')->find((int) $id);

        if (! $article instanceof Article) {
            return null;
        }

        if (! ArticleRules::canEdit($caller->user, $article)) {
            throw ApiRefusal::forbidden();
        }

        if ($article->status !== ArticleStatus::Draft) {
            throw new ApiRefusal('not_a_draft');
        }

        $holder = $this->locks->holder($article->id);

        if ($holder !== null && $holder['id'] !== $caller->user->id) {
            throw new ApiRefusal('locked');
        }

        // What was not sent stays as it is.
        $current = [
            'headline' => $article->headline,
            'subheadline' => $article->subheadline,
            'standfirst' => $article->standfirst,
            'body' => $article->body,
            'slug' => $article->slug,
            'genre' => $article->genre->value,
            'genre_data' => $article->genre_data ?? [],
            'category_id' => $article->category_id,
            'lead_media_id' => $article->lead_media_id,
            'tags' => array_map(static fn (TermData $t): string => $t->name, $this->terms->many(Terms::TAG, $article->tagIds(), $article->locale)),
            'topic_ids' => $article->topicIds(),
            'author_ids' => array_values($article->authors->map(static fn (Author $a): int => $a->id)->all()),
            'seo_title' => $article->seo_title,
            'seo_description' => $article->seo_description,
            'social_title' => $article->social_title,
            'social_description' => $article->social_description,
            'is_premium' => $article->is_premium,
        ];

        $this->save->handle($article, [...$current, ...$this->fields($data)], $caller->user->id);

        return $this->record($article->refresh()->load(['authors', 'updates']), $caller, true);
    }

    /**
     * The fields sent, as SaveArticle takes them.
     *
     * @param  array<string, mixed>  $data
     * @return array{headline?: string, subheadline?: string|null, standfirst?: string|null, body?: array<mixed>|null, genre?: string, category_id?: int|null, lead_media_id?: int|null, tags?: list<string>, topic_ids?: list<int>, author_ids?: list<int>, seo_title?: string|null, seo_description?: string|null, is_premium?: bool}
     */
    private function fields(array $data): array
    {
        $text = static fn (mixed $value): ?string => is_string($value) && trim($value) !== '' ? trim($value) : null;
        $int = static fn (mixed $value): ?int => is_numeric($value) ? (int) $value : null;
        $fields = [];

        // Validation already holds the headline and genre to a real value when they are sent.
        if ($text($data['headline'] ?? null) !== null) {
            $fields['headline'] = $text($data['headline'] ?? null);
        }

        if (is_string($data['genre'] ?? null)) {
            $fields['genre'] = $data['genre'];
        }

        if (array_key_exists('subheadline', $data)) {
            $fields['subheadline'] = $text($data['subheadline']);
        }

        if (array_key_exists('standfirst', $data)) {
            $fields['standfirst'] = $text($data['standfirst']);
        }

        if (array_key_exists('seo_title', $data)) {
            $fields['seo_title'] = $text($data['seo_title']);
        }

        if (array_key_exists('seo_description', $data)) {
            $fields['seo_description'] = $text($data['seo_description']);
        }

        if (array_key_exists('category_id', $data)) {
            $fields['category_id'] = $int($data['category_id']);
        }

        if (array_key_exists('lead_media_id', $data)) {
            $fields['lead_media_id'] = $int($data['lead_media_id']);
        }

        if (array_key_exists('body_html', $data)) {
            $html = $text($data['body_html']);
            $fields['body'] = $html !== null ? HtmlImport::document($html) : null;
        }

        if (array_key_exists('tags', $data)) {
            $fields['tags'] = array_values(array_filter(array_map(static fn (mixed $t): string => is_string($t) ? trim($t) : '', (array) $data['tags']), static fn (string $t): bool => $t !== ''));
        }

        if (array_key_exists('topic_ids', $data)) {
            $fields['topic_ids'] = $this->ints($data['topic_ids']);
        }

        if (array_key_exists('author_ids', $data)) {
            $fields['author_ids'] = $this->ints($data['author_ids']);
        }

        if (array_key_exists('is_premium', $data)) {
            $fields['is_premium'] = (bool) $data['is_premium'];
        }

        return $fields;
    }

    /** @return list<int> */
    private function ints(mixed $values): array
    {
        return array_values(array_unique(array_map(intval(...), array_filter((array) $values, is_numeric(...)))));
    }

    /**
     * One story as the API shows it. A live one's text goes through the access policy; a draft answering a write is
     * its writer's own, whole.
     *
     * @return array<string, mixed>
     */
    private function record(Article $article, ApiCaller $caller, bool $written): array
    {
        $locale = $article->locale;
        $full = true;
        $limit = null;

        if (! $written) {
            $decision = $this->access->forApi(new ArticleAccess($article->id, $article->is_premium, $article->category_id, $article->genre->value, $locale), $caller->has('articles:full_text'));
            $full = $decision->full;
            $limit = $full ? null : $decision->teaserBlocks;
        }

        $tagIds = $article->tagIds();
        $moment = static fn (?CarbonImmutable $at): ?string => $at?->utc()->toIso8601ZuluString();

        return [
            'id' => $article->id,
            'locale' => $locale,
            'status' => $article->status->value,
            'url' => $article->isPublished() ? $this->slugs->url(Article::TYPE, $article->id, $locale) : null,
            'headline' => $article->headline,
            'subheadline' => $article->subheadline,
            'standfirst' => $article->standfirst,
            'body_html' => $this->renderer->html($article->body, $locale, $limit),
            'full_text' => $full,
            'genre' => $article->genre->value,
            'category_id' => $article->category_id,
            'tags' => array_map(static fn (TermData $t): string => $t->name, $this->terms->many(Terms::TAG, $tagIds, $locale)),
            'tag_ids' => $tagIds,
            'topic_ids' => $article->topicIds(),
            'media_topics' => array_map(static fn (string $code): string => 'medtop:'.$code, $article->media_topics ?? []),
            'author_ids' => array_values($article->authors->map(static fn (Author $a): int => $a->id)->all()),
            'authors' => array_values($article->authors->map(fn (Author $a): array => ['id' => $a->id, 'name' => $a->name, 'url' => $this->slugs->url(Author::TYPE, $a->id, $locale)])->all()),
            'lead_media_id' => $article->lead_media_id,
            'lead_image' => $this->images->of($article->lead_media_id, $locale),
            'is_premium' => $article->is_premium,
            'seo_title' => $article->seo_title,
            'seo_description' => $article->seo_description,
            'word_count' => $article->word_count,
            'read_minutes' => $article->read_minutes,
            'updates' => array_values($article->updates->map(static fn (ArticleUpdate $u): array => ['kind' => $u->kind->value, 'note' => $u->note, 'published_at' => $u->published_at->utc()->toIso8601ZuluString()])->all()),
            'published_at' => $moment($article->published_at),
            'modified_at' => $moment($article->content_updated_at),
            'updated_at' => $moment($article->updated_at),
        ];
    }
}
