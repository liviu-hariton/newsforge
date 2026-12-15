<?php

declare(strict_types=1);

namespace App\Modules\Content\Public;

use App\Modules\Analytics\Contracts\PageCounts;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Content\Body\Markdown;
use App\Modules\Content\Body\Renderer;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\ArticleAudio;
use App\Modules\Content\Models\Author;
use App\Modules\Content\Models\LegalTakedown;
use App\Modules\Content\Support\Narration;
use App\Modules\Distribution\Contracts\PreferredSources;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Distribution\Data\ArticleMarkup;
use App\Modules\Live\Contracts\LiveCoverage;
use App\Modules\Live\Data\LiveData;
use App\Modules\Live\Data\LivePostData;
use App\Modules\Media\Contracts\MediaLibrary;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Data\ArticleAccess;
use App\Modules\Taxonomy\Contracts\ExplainsGone;
use App\Modules\Taxonomy\Contracts\MediaTopics;
use App\Modules\Taxonomy\Contracts\SlugHandler;
use App\Modules\Taxonomy\Contracts\SlugHandlers;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\MediaTopic;
use App\Modules\Taxonomy\Data\SlugMatch;
use App\Modules\Taxonomy\Data\TermData;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The article page. Text, authors, dates and corrections are in the first
 * HTML; readers without access to a premium story get only its teaser.
 */
final readonly class ArticlePage implements ExplainsGone, SlugHandler
{
    public function __construct(
        private Renderer $renderer,
        private PageCounts $counts,
        private AccessPolicy $access,
        private MediaLibrary $media,
        private Terms $terms,
        private SlugRegistry $slugs,
        private Articles $articles,
        private StructuredData $schema,
        private Markdown $markdown,
        private PreferredSources $preferred,
        private Pages $pages,
        private LiveCoverage $live,
        private ReaderAccounts $readers,
        private ReaderLists $lists,
        private MediaTopics $topics,
    ) {}

    public function render(Request $request, SlugMatch $match): Response
    {
        $article = Article::query()->with(['authors', 'updates'])->find($match->id);

        abort_if(! $article instanceof Article || $article->status === ArticleStatus::Unpublished, 410);
        abort_unless($article->isPublished() && $article->published_at !== null && ! $article->published_at->isFuture(), 404);

        $locale = $article->locale;
        $access = new ArticleAccess($article->id, $article->is_premium, $article->category_id, $article->genre->value, $locale);
        $decision = $this->access->decide($request, $access);
        $photos = $this->media->many(array_values(array_filter([$article->lead_media_id, ...$article->authors->map(static fn (Author $a): ?int => $a->photo_media_id)->all()])), $locale);
        $categoryIds = $article->category_id === null ? [] : [$article->category_id];
        $canonical = (string) $this->slugs->url(Article::TYPE, $article->id, $locale);

        if ($request->attributes->get(SlugHandlers::MARKDOWN) === true || $request->prefers(['text/html', 'text/markdown']) === 'text/markdown') {
            // The Markdown version is a full read too: it counts towards the meter like the page.
            $markdown = $this->markdownVersion($article, $decision->full ? null : $decision->teaserBlocks, $canonical);
            $this->access->remember($request, $markdown, $access, $decision);

            return $markdown;
        }

        // One more view of the story, counted without anything about the reader.
        $this->counts->hit($request, $article->id, $locale);

        // The reader's history, only when they turned it on (it is off for every account until then).
        $reader = $request->hasSession() ? $this->readers->current() : null;

        if ($reader instanceof ReaderView && $reader->historyEnabled) {
            $this->lists->recordRead($reader->id, $article->id);
        }

        $trail = $article->category_id === null ? [] : $this->terms->categoryTrail($article->category_id, $locale);
        $tags = $this->terms->many(Terms::TAG, $article->tagIds(), $locale);
        $lead = $article->lead_media_id === null ? null : ($photos[$article->lead_media_id] ?? null);
        // Live coverage: posts only for readers with access to the whole story, as for its text.
        $order = $request->query('order');
        $live = $decision->full ? $this->live->for($article->id, $order === 'oldest' ? false : ($order === 'newest' ? true : null), 20, $request->filled('before') ? $request->integer('before') : null) : null;
        $authors = $article->authors->map(fn (Author $author): array => [
            'author' => $author,
            'url' => $this->slugs->url(Author::TYPE, $author->id, $locale),
            'photo' => $author->photo_media_id === null ? null : ($photos[$author->photo_media_id] ?? null),
        ])->all();

        $response = response()->view('public.article', [
            'article' => $article,
            'locale' => $locale,
            'decision' => $decision,
            'audio' => $decision->full && ArticleAudio::query()->where('article_id', $article->id)->first()?->matches(Narration::hash($article)) === true ? route('content.audio', $article->id) : null,
            'body' => $this->renderer->html($article->body, $locale, $decision->full ? null : $decision->teaserBlocks),
            'lead' => $lead,
            'trail' => $trail,
            'tags' => $tags,
            'topics' => $this->terms->many(Terms::TOPIC, $article->topicIds(), $locale),
            'authors' => $authors,
            'translations' => $this->translations($article),
            'related' => $categoryIds === [] ? [] : $this->articles->query(new ArticleQuery(locale: $locale, categoryIds: $categoryIds, excludeIds: [$article->id], limit: 3)),
            'canonical' => $canonical,
            'gated' => $this->access->gated($access),
            'preferredSources' => $this->preferred->url(),
            'correctionsUrl' => $this->pages->correctionsUrl($locale),
            'live' => $live,
            'jsonLd' => $this->schema->article(new ArticleMarkup(
                schemaType: $live instanceof LiveData ? 'LiveBlogPosting' : $article->genre->schemaType(),
                headline: $article->headline,
                description: $article->seo_description ?? $article->standfirst,
                url: $canonical,
                locale: $locale,
                published: $article->published_at,
                modified: $article->content_updated_at,
                authors: array_values(array_map(static fn (array $entry): array => ['name' => $entry['author']->name, 'url' => $entry['url'], 'jobTitle' => is_string($job = $entry['author']->getTranslation('job_title', $locale, false)) && $job !== '' ? $job : null], $authors)),
                images: array_values(array_filter([$lead?->fallbacks['wide'] ?? null, $lead?->fallbacks['card'] ?? null, $lead?->fallbacks['square'] ?? null])),
                section: $trail === [] ? null : $trail[count($trail) - 1]->name,
                keywords: array_map(static fn (TermData $t): string => $t->name, $tags),
                wordCount: $article->word_count,
                // Behind the paywall for someone (members-only, or under the meter): the markup says so, never cloaked.
                isPremium: $this->access->gated($access),
                trail: array_map(static fn (TermData $t): array => ['name' => $t->name, 'url' => $t->url], $trail),
                sponsor: $article->genre->value === 'sponsored' && is_string($article->genre_data['sponsor_name'] ?? null) ? $article->genre_data['sponsor_name'] : null,
                live: $live instanceof LiveData ? [
                    'start' => $live->startedAt,
                    'end' => $live->endedAt,
                    'updates' => array_map(static fn (LivePostData $post): array => ['id' => $post->id, 'headline' => $post->headline, 'body' => $post->body, 'published' => $post->publishedAt], $live->posts),
                ] : null,
                subjects: array_map(static fn (MediaTopic $topic): array => ['name' => $topic->label, 'uri' => $topic->uri()], $this->subjects($article, $trail, $locale)),
            )),
        ]);
        $this->access->remember($request, $response, $access, $decision);

        return $response;
    }

    /** A story taken down for a legal reason, with a notice: say so, and nothing about the story. */
    public function gone(Request $request, SlugMatch $match): ?Response
    {
        $article = Article::query()->find($match->id, ['id', 'locale', 'status', 'legal_hold_at']);

        if (! $article instanceof Article || $article->legal_hold_at === null || $article->status !== ArticleStatus::Unpublished) {
            return null;
        }

        $takedown = LegalTakedown::query()->where('article_id', $article->id)->whereNull('lifted_at')->where('public_notice', true)->latest('id')->first();

        return $takedown instanceof LegalTakedown ? response()->view('public.removed', ['date' => $takedown->created_at, 'locale' => $article->locale], 410) : null;
    }

    /** The same story as Markdown, through the same access decision. */
    private function markdownVersion(Article $article, ?int $limit, string $canonical): Response
    {
        $lines = ['# '.$article->headline, ''];

        if ($article->standfirst) {
            $lines[] = '> '.$article->standfirst;
            $lines[] = '';
        }

        foreach ($article->key_points ?? [] as $point) {
            $lines[] = '- '.$point;
        }

        if (($article->key_points ?? []) !== []) {
            $lines[] = '';
        }

        $names = $article->authors->map(static fn (Author $a): string => $a->name)->all();
        $lines[] = trim(($names === [] ? '' : __('content.public.by').' '.implode(', ', $names).' · ').($article->published_at?->toIso8601String() ?? ''));
        $lines[] = '';
        $lines[] = $this->markdown->text($article->body, $article->locale, $limit);

        if ($limit !== null) {
            $lines[] = '*'.__('content.public.premium_teaser').'*';
        }

        foreach ($article->updates as $update) {
            $lines[] = '';
            $lines[] = '**'.$update->kind->label().' ('.$update->published_at->toDateString().'):** '.$update->note;
        }

        return response(trim(implode("\n", $lines))."\n", 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Link' => '<'.$canonical.'>; rel="canonical"',
            'Vary' => 'Accept',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * The story's IPTC Media Topics: its own, then its section's (or the
     * nearest parent section's that has one).
     *
     * @param  list<TermData>  $trail
     * @return list<MediaTopic>
     */
    private function subjects(Article $article, array $trail, string $locale): array
    {
        $section = null;

        foreach (array_reverse($trail) as $category) {
            if ($category->mediaTopic !== null) {
                $section = $category->mediaTopic;

                break;
            }
        }

        return $this->topics->many([...$article->media_topics ?? [], ...($section === null ? [] : [$section])], $locale);
    }

    /** @return array<string, string> locale => URL of every published edition of the story */
    private function translations(Article $article): array
    {
        $urls = [];

        foreach (Article::query()->live()->where('translation_group', $article->translation_group)->get(['id', 'locale']) as $edition) {
            $url = $this->slugs->url(Article::TYPE, $edition->id, $edition->locale);

            if ($url !== null) {
                $urls[$edition->locale] = $url;
            }
        }

        return $urls;
    }
}
