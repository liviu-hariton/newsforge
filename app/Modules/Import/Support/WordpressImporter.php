<?php

declare(strict_types=1);

namespace App\Modules\Import\Support;

use App\Modules\Comments\Contracts\CommentImport;
use App\Modules\Content\Contracts\ContentImport;
use App\Modules\Content\Data\ImportedArticle;
use App\Modules\Content\Data\ImportedAuthor;
use App\Modules\Content\Data\ImportedPage;
use App\Modules\Import\Models\ImportItem;
use App\Modules\Import\Models\ImportRecord;
use App\Modules\Import\Models\ImportRun;
use App\Modules\Import\Wordpress\Markup;
use App\Modules\Import\Wordpress\RestReader;
use App\Modules\Import\Wordpress\WxrReader;
use App\Modules\Media\Contracts\MediaImport;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Taxonomy\Contracts\SlugRegistry;
use App\Modules\Taxonomy\Contracts\TaxonomyImport;
use App\Modules\Taxonomy\Contracts\Terms;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Runs an import one step at a time, so a queue job (or the console command)
 * can stop and resume between steps:
 *
 *  read     the source into import_items (a WXR file at once, the REST API a page per step)
 *  terms    authors, categories and tags, with redirects from their old addresses
 *  content  posts and pages, a few per step, with their images and comments
 *
 * Every record made is remembered per site (import_records): importing the
 * same site again brings only what is new. One item that fails is skipped
 * with a warning; the import goes on.
 */
final readonly class WordpressImporter
{
    public const int BATCH = 10;

    private const int IMAGE_BYTES = 40 * 1024 * 1024;

    public function __construct(
        private WxrReader $wxr,
        private RestReader $rest,
        private PublicWeb $web,
        private ContentImport $content,
        private TaxonomyImport $taxonomy,
        private Terms $terms,
        private MediaImport $media,
        private CommentImport $comments,
        private SlugRegistry $slugs,
    ) {}

    /** @return bool whether there is more to do */
    public function step(ImportRun $run): bool
    {
        if (! $run->isActive()) {
            return false;
        }

        if ($run->status === 'queued') {
            $run->forceFill(['status' => 'running', 'started_at' => now()])->save();
        }

        try {
            $more = match ($run->stage) {
                'read' => $this->read($run),
                'terms' => $this->termsStep($run),
                'content' => $this->contentStep($run),
                default => false,
            };
        } catch (RuntimeException $error) {
            $this->fail($run, in_array($error->getMessage(), ['not_wxr', 'no_rest', 'rest_failed'], true) ? $error->getMessage() : 'unexpected');
            report($error);

            return false;
        }

        $run->save();

        if (! $more) {
            $this->finish($run);
        }

        return $more;
    }

    public function cancel(ImportRun $run): void
    {
        if ($run->isActive()) {
            $run->forceFill(['status' => 'cancelled', 'finished_at' => now()])->save();
            $this->cleanUp($run);
        }
    }

    /** Ends the import as failed (reason: not_wxr, no_rest, rest_failed, unexpected) and clears what it staged. */
    public function fail(ImportRun $run, string $reason): void
    {
        $run->forceFill(['status' => 'failed', 'error' => $reason, 'finished_at' => now()])->save();
        $this->cleanUp($run);
    }

    private function read(ImportRun $run): bool
    {
        $sink = $this->sink($run);

        if ($run->source === 'wxr') {
            $site = $this->wxr->read(Storage::disk('local')->path((string) $run->file), $sink);
            $sink(null, null, null);
            $run->site = $site !== '' ? RestReader::site($site) : 'wxr-'.$run->id;
        } else {
            $api = $this->restApi($run);
            $cursor = $this->rest->step((string) $run->site, $run->cursor, $sink);
            $sink(null, null, null);

            if ($cursor !== null) {
                $run->cursor = $cursor;

                return true;
            }

            // Later steps still ask the site (attachments, comments) the way that worked.
            $run->cursor = ['api' => $api];
        }

        $run->forceFill([
            'stage' => 'terms',
            'total' => $run->items()->whereIn('kind', $this->contentKinds($run))->count(),
        ]);

        return true;
    }

    private function termsStep(ImportRun $run): bool
    {
        $locale = $run->locale;

        foreach ($run->items()->where('kind', 'author')->orderBy('id')->cursor() as $item) {
            $payload = $item->payload;
            $existing = $this->record($run, 'author', $item->source_id);
            $id = $existing ?? $this->content->author(new ImportedAuthor(self::str($payload['name'] ?? '') ?: $item->source_id, self::str($payload['login'] ?? '') ?: null, self::str($payload['email'] ?? '') ?: null, self::str($payload['bio'] ?? '') ?: null, $locale));

            if ($existing === null) {
                $this->remember($run, 'author', $item->source_id, $id);
                $run->count('authors');
            }

            $this->redirect($run, ContentImport::AUTHOR, $id, $payload['link'] ?? null);
        }

        $categories = $run->items()->where('kind', 'category')->get()->keyBy('source_id');
        $made = [];
        $make = function (string $sourceId, array $seen = []) use (&$make, &$made, $categories, $run, $locale): ?int {
            if (array_key_exists($sourceId, $made)) {
                return $made[$sourceId];
            }

            $item = $categories->get($sourceId);

            if (! $item instanceof ImportItem || in_array($sourceId, $seen, true)) {
                return null;
            }

            $payload = $item->payload;
            $parentSource = self::str($payload['parent'] ?? '');
            $parent = $parentSource !== '' ? $make($parentSource, [...$seen, $sourceId]) : null;
            $existing = $this->record($run, 'category', $sourceId);
            $id = $existing ?? $this->taxonomy->category(self::str($payload['name'] ?? ''), self::str($payload['slug'] ?? '') ?: null, $parent, self::str($payload['description'] ?? '') ?: null, $locale);

            if ($existing === null) {
                $this->remember($run, 'category', $sourceId, $id);
                $run->count('categories');
            }

            $this->redirect($run, Terms::CATEGORY, $id, $payload['link'] ?? $this->categoryPath($categories->all(), $sourceId));

            return $made[$sourceId] = $id;
        };

        foreach ($categories->keys() as $sourceId) {
            $make((string) $sourceId);
        }

        // Tags the imported posts use (WordPress also exports unused ones), with their old addresses.
        $used = DB::table('import_items')->where('import_id', $run->id)->whereIn('kind', ['post', 'page'])
            ->selectRaw("distinct jsonb_array_elements_text(payload->'tags') as name")->pluck('name')->all();
        $links = $run->items()->where('kind', 'tag')->get()->mapWithKeys(static fn (ImportItem $tag): array => [mb_strtolower(self::str($tag->payload['name'] ?? '')) => $tag->payload['link'] ?? 'tag/'.$tag->source_id])->all();

        foreach ($used as $name) {
            $name = self::str($name);

            foreach ($name !== '' ? $this->terms->tagIds([$name], $locale) : [] as $tagId) {
                $this->redirect($run, Terms::TAG, $tagId, $links[mb_strtolower($name)] ?? null);
            }
        }

        $run->stage = 'content';

        return true;
    }

    private function contentStep(ImportRun $run): bool
    {
        $items = $run->items()->whereIn('kind', $this->contentKinds($run))->whereNull('done_at')->orderBy('id')->limit(self::BATCH)->get();

        foreach ($items as $item) {
            try {
                $this->post($run, $item);
            } catch (Throwable $error) {
                report($error);
                $run->count('skipped');
                $run->warn(__('import.warnings.failed', ['title' => self::str($item->payload['title'] ?? $item->source_id), 'reason' => class_basename($error)]));
            }

            $item->forceFill(['done_at' => now()])->save();
            $run->processed++;
        }

        return $items->count() === self::BATCH;
    }

    private function post(ImportRun $run, ImportItem $item): void
    {
        $p = $item->payload;
        $kind = $item->kind;

        if ($this->record($run, $kind, $item->source_id) !== null) {
            return;
        }

        $status = match (self::str($p['status'] ?? '')) {
            'publish' => 'published',
            'future' => 'scheduled',
            'draft', 'pending', 'private' => 'draft',
            default => null,
        };
        $title = self::str($p['title'] ?? '');

        if ($status === null || ($status === 'draft' && ! $run->option('drafts'))) {
            $run->count('skipped');

            return;
        }

        if (($p['protected'] ?? false) === true) {
            $status = 'draft';
            $run->warn(__('import.warnings.protected', ['title' => $title]));
        }

        $html = Markup::prepare(self::str($p['html'] ?? ''), ($p['rendered'] ?? false) === true, (string) $run->site, $this->mediaFinder($run), $this->galleryFinder($run));
        $date = $this->date($p['date'] ?? null);
        $locale = $run->locale;

        if ($kind === 'page') {
            $id = $this->content->page(new ImportedPage($locale, $title, $html, $status === 'published', $date, self::str($p['slug'] ?? '') ?: null, $run->user_id));
            $this->remember($run, 'page', $item->source_id, $id);
            $run->count('pages');

            if ($status === 'published') {
                $this->redirect($run, ContentImport::PAGE, $id, $p['link'] ?? null);
            }

            return;
        }

        [$categoryId, $extraCategories] = $this->categories($run, is_array($p['categories'] ?? null) ? $p['categories'] : []);
        $author = $this->record($run, 'author', self::str($p['author'] ?? ''));
        $thumbnail = self::str($p['thumbnail'] ?? '');
        $plain = trim(strip_tags($html));
        $excerpt = trim((string) preg_replace('/\s*(\[(&hellip;|…|\.\.\.)\]|&hellip;|…)\s*$/u', '', self::str($p['excerpt'] ?? '')));

        $id = $this->content->article(new ImportedArticle(
            locale: $locale,
            headline: $title,
            html: $html,
            status: $status,
            publishedAt: $date,
            modifiedAt: $this->date($p['modified'] ?? null),
            slug: self::str($p['slug'] ?? '') ?: null,
            // WordPress's excerpt, unless it is only the start of the text (the REST API makes one up).
            standfirst: $excerpt !== '' && ! str_starts_with(preg_replace('/\s+/u', ' ', html_entity_decode($plain)) ?? '', mb_substr($excerpt, 0, 60)) ? $excerpt : null,
            authorIds: $author !== null ? [$author] : [],
            categoryId: $categoryId,
            tags: array_values(array_unique([...array_map(self::str(...), is_array($p['tags'] ?? null) ? $p['tags'] : []), ...$extraCategories])),
            leadMediaId: $thumbnail !== '' ? $this->attachment($run, $thumbnail) : null,
            createdBy: $run->user_id,
        ));
        $this->remember($run, 'post', $item->source_id, $id);
        $run->count('posts');

        if ($status === 'published') {
            $this->redirect($run, ContentImport::ARTICLE, $id, $p['link'] ?? null);
        }

        if ($run->option('comments')) {
            $this->commentsOf($run, $item, $id);
        }
    }

    /**
     * The story's category (the first one WordPress gives, other than the
     * default "uncategorized"), and the names of the others, kept as tags.
     *
     * @param  array<mixed>  $sourceIds
     * @return array{0: int|null, 1: list<string>}
     */
    private function categories(ImportRun $run, array $sourceIds): array
    {
        $first = null;
        $others = [];

        foreach ($sourceIds as $sourceId) {
            $item = $run->items()->where('kind', 'category')->where('source_id', self::str($sourceId))->first();
            $slug = $item instanceof ImportItem ? self::str($item->payload['slug'] ?? '') : '';
            $id = $this->record($run, 'category', self::str($sourceId));

            if ($id === null || in_array($slug, ['uncategorized', 'fara-categorie', 'necategorizat'], true)) {
                continue;
            }

            if ($first === null) {
                $first = $id;

                continue;
            }

            $others[] = self::str($item?->payload['name'] ?? '');
        }

        return [$first, array_values(array_filter($others))];
    }

    private function commentsOf(ImportRun $run, ImportItem $item, int $articleId): void
    {
        $comments = $item->payload['comments'] ?? null;

        if (! is_array($comments)) {
            $comments = $run->source === 'rest' ? $this->rest->comments((string) $run->site, $run->cursor ?? [], $item->source_id) : [];
        }

        usort($comments, static fn (mixed $a, mixed $b): int => [is_array($a) ? self::str($a['date'] ?? '') : '', is_array($a) ? (int) self::str($a['id'] ?? '0') : 0] <=> [is_array($b) ? self::str($b['date'] ?? '') : '', is_array($b) ? (int) self::str($b['id'] ?? '0') : 0]);
        $made = [];

        foreach ($comments as $comment) {
            if (! is_array($comment) || trim(strip_tags(self::str($comment['body'] ?? ''))) === '') {
                continue;
            }

            $parent = self::str($comment['parent'] ?? '');
            $made[self::str($comment['id'] ?? '')] = $this->comments->comment(
                $articleId,
                $parent !== '' ? ($made[$parent] ?? null) : null,
                self::str($comment['author'] ?? ''),
                self::str($comment['body'] ?? ''),
                $this->date($comment['date'] ?? null) ?? CarbonImmutable::now(),
                ($comment['approved'] ?? false) === true,
            );
            $run->count('comments');
        }
    }

    /** @return Closure(string, string|null): ?int */
    private function mediaFinder(ImportRun $run): Closure
    {
        return fn (string $url, ?string $attachmentId): ?int => $attachmentId !== null && ($found = $this->attachment($run, $attachmentId)) !== null ? $found : $this->image($run, $url, null);
    }

    /** @return Closure(list<string>): list<int> */
    private function galleryFinder(ImportRun $run): Closure
    {
        return function (array $ids) use ($run): array {
            $media = [];

            foreach ($ids as $id) {
                $found = is_string($id) ? $this->attachment($run, $id) : null;

                if ($found !== null) {
                    $media[] = $found;
                }
            }

            return $media;
        };
    }

    /** A WordPress attachment as a library image: from the export, or asked of the site. */
    private function attachment(ImportRun $run, string $sourceId): ?int
    {
        $known = $this->record($run, 'attachment', $sourceId);

        if ($known !== null || ! $run->option('media')) {
            return $known;
        }

        $payload = $run->items()->where('kind', 'attachment')->where('source_id', $sourceId)->value('payload');
        $payload = is_string($payload) ? json_decode($payload, true) : $payload;

        if (! is_array($payload) && $run->source === 'rest') {
            $payload = $this->rest->attachment((string) $run->site, $run->cursor ?? [], $sourceId);
        }

        if (! is_array($payload) || self::str($payload['url'] ?? '') === '') {
            return null;
        }

        $id = $this->image($run, self::str($payload['url']), $payload);

        if ($id !== null) {
            $this->remember($run, 'attachment', $sourceId, $id);
        }

        return $id;
    }

    /**
     * Downloads an image of the site (its own host, or WordPress uploads on a
     * CDN) into the library. Other sites' images are not copied.
     *
     * @param  array<mixed>|null  $meta  the attachment's title, alt text and caption
     */
    private function image(ImportRun $run, string $url, ?array $meta): ?int
    {
        if (! $run->option('media') || ! preg_match('~^https?://~i', $url)) {
            return null;
        }

        $key = 'u'.hash('xxh128', $url);
        $known = $this->record($run, 'attachment', $key);

        if ($known !== null) {
            return $known;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $site = (string) preg_replace('/^www\./', '', strtolower((string) parse_url((string) $run->site, PHP_URL_HOST)));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($site === '' || ! (preg_replace('/^www\./', '', $host) === $site || str_ends_with($host, '.'.$site) || str_contains($path, '/wp-content/uploads/'))) {
            $run->warn(__('import.warnings.foreign_image', ['url' => $url]));

            return null;
        }

        // A resized copy (photo-1024x683.jpg): the original first.
        $original = (string) preg_replace('/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $url);
        $download = null;

        foreach (array_unique([$original, $url]) as $candidate) {
            $download = $this->web->download($candidate, self::IMAGE_BYTES);

            if ($download?->path !== null) {
                break;
            }
        }

        if ($download?->path === null) {
            $run->warn(__('import.warnings.image_unreachable', ['url' => $url]));

            return null;
        }

        try {
            $id = $this->media->image($download->path, basename($path) ?: 'imagine.jpg', $run->locale, self::str($meta['title'] ?? '') ?: null, self::str($meta['alt'] ?? '') ?: null, self::str($meta['caption'] ?? '') ?: null, null, $run->user_id);
        } finally {
            File::delete($download->path);
        }

        if ($id === null) {
            $run->warn(__('import.warnings.not_image', ['url' => $url]));

            return null;
        }

        $this->remember($run, 'attachment', $key, $id);
        $run->count('media');

        return $id;
    }

    /** Points the item's old address at its new one, when they differ. */
    private function redirect(ImportRun $run, string $type, int $id, mixed $link): void
    {
        if (! $run->option('redirects') || ! is_string($link) || trim($link) === '') {
            return;
        }

        $path = preg_match('~^https?://~i', $link) ? (string) parse_url($link, PHP_URL_PATH) : $link;
        $path = $this->slugs->normalise(rawurldecode($path));
        $current = $this->content->path($type, $id, $run->locale) ?? $this->slugs->currentPath($type, $id, $run->locale);

        if ($path === '' || $current === null || $path === $current) {
            return;
        }

        if ($this->slugs->redirect($type, $id, $run->locale, $path)) {
            $run->count('redirects');
        }
    }

    /**
     * WordPress's default address of a category: category/parent/child.
     *
     * @param  array<array-key, ImportItem>  $categories
     */
    private function categoryPath(array $categories, string $sourceId): string
    {
        $segments = [];

        for ($i = 0; $i < 10 && isset($categories[$sourceId]); $i++) {
            $payload = $categories[$sourceId]->payload;
            array_unshift($segments, self::str($payload['slug'] ?? ''));
            $sourceId = self::str($payload['parent'] ?? '');
        }

        return 'category/'.implode('/', array_filter($segments));
    }

    /**
     * Gathers items and stores them two hundred at a time; a null kind flushes.
     *
     * @return Closure(string|null, string|null, array<string, mixed>|null): void
     */
    private function sink(ImportRun $run): Closure
    {
        $rows = [];

        return static function (?string $kind, ?string $id, ?array $payload) use (&$rows, $run): void {
            if ($kind !== null && $id !== null && $payload !== null) {
                $rows[$kind.':'.$id] = ['import_id' => $run->id, 'kind' => $kind, 'source_id' => mb_substr($id, 0, 64), 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)];
            }

            if ($rows !== [] && ($kind === null || count($rows) >= 200)) {
                ImportItem::query()->insertOrIgnore(array_values($rows));
                $rows = [];
            }
        };
    }

    private function record(ImportRun $run, string $kind, string $sourceId): ?int
    {
        if ($sourceId === '') {
            return null;
        }

        $id = ImportRecord::query()->where('site', (string) $run->site)->where('kind', $kind)->where('source_id', mb_substr($sourceId, 0, 64))->value('target_id');

        return is_numeric($id) ? (int) $id : null;
    }

    private function remember(ImportRun $run, string $kind, string $sourceId, int $id): void
    {
        ImportRecord::query()->insertOrIgnore(['site' => (string) $run->site, 'kind' => $kind, 'source_id' => mb_substr($sourceId, 0, 64), 'target_id' => $id, 'created_at' => now()]);
    }

    /** @return list<string> */
    private function contentKinds(ImportRun $run): array
    {
        return $run->option('pages') ? ['post', 'page'] : ['post'];
    }

    private function restApi(ImportRun $run): string
    {
        return is_string($run->cursor['api'] ?? null) ? $run->cursor['api'] : 'pretty';
    }

    private function finish(ImportRun $run): void
    {
        if ($run->isActive()) {
            $run->forceFill(['status' => 'done', 'stage' => 'done', 'finished_at' => now()])->save();
        }

        $this->cleanUp($run);
    }

    /** The uploaded export and the staged items hold the old site's data: they go when the import ends. */
    private function cleanUp(ImportRun $run): void
    {
        if ($run->file !== null) {
            Storage::disk('local')->delete($run->file);
            $run->forceFill(['file' => null])->save();
        }

        $run->items()->delete();
    }

    private static function str(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            // In the application's zone, as every other date is stored.
            return CarbonImmutable::parse($value)->setTimezone(config()->string('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
