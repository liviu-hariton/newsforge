<?php

declare(strict_types=1);

namespace App\Website\Docs;

use Illuminate\Support\Str;

/**
 * The documentation in docs/, as newsforge.eu serves it under /docs: docs/README.md is the index
 * and its lists are the navigation; docs/admin/stories.md is /docs/admin/stories. Links between
 * pages are written as relative .md paths (they work on GitHub too) and become site paths here.
 */
final readonly class DocsLibrary
{
    /** docs/admin/stories → "admin/stories"; lowercase words, hyphens and slashes only. */
    public const string PATH = '[a-z0-9]+(?:-[a-z0-9]+)*(?:/[a-z0-9]+(?:-[a-z0-9]+)*)*';

    public function __construct(private string $root, private string $base = '/docs') {}

    /** The page at a docs path ('' is the index), or null when there is none. */
    public function find(string $path): ?DocPage
    {
        $file = $this->file($path);

        if ($file === null) {
            return null;
        }

        $markdown = (string) file_get_contents($file);
        $title = preg_match('/^#\s+(.+)$/m', $markdown, $match) === 1 ? trim($match[1]) : Str::headline(basename($path));

        $html = $this->html($markdown, $path);

        return new DocPage($path, $title, $this->summary($markdown), $markdown, $html, $this->headings($html));
    }

    /**
     * The navigation: each "## Group" of the index with its links, in order.
     *
     * @return list<array{title: string, links: list<array{path: string, title: string}>}>
     */
    public function navigation(): array
    {
        $index = $this->file('');

        if ($index === null) {
            return [];
        }

        $groups = [];
        $title = null;
        $links = [];

        foreach ([...preg_split('/\R/', (string) file_get_contents($index)) ?: [], '## '] as $line) {
            if (preg_match('/^##\s*(.*)$/', $line, $heading) === 1) {
                if ($title !== null && $links !== []) {
                    $groups[] = ['title' => $title, 'links' => $links];
                }

                [$title, $links] = [trim($heading[1]), []];

                continue;
            }

            if ($title !== null && preg_match('/^-\s+\[([^\]]+)\]\(([^)#\s]+\.md)\)/', $line, $link) === 1) {
                $links[] = ['path' => $this->resolve('', $link[2]), 'title' => $link[1]];
            }
        }

        return $groups;
    }

    /** The public address of a docs path. */
    public function url(string $path): string
    {
        return url($this->base.($path === '' ? '' : '/'.$path));
    }

    private function file(string $path): ?string
    {
        if ($path !== '' && preg_match('~^'.self::PATH.'$~', $path) !== 1) {
            return null;
        }

        $root = realpath($this->root);
        $file = realpath($this->root.'/'.($path === '' ? 'README' : $path).'.md');

        // A real file inside docs/ only (no README.md below the index, no way out of the folder).
        return $root !== false && $file !== false && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file) ? $file : null;
    }

    private function summary(string $markdown): ?string
    {
        foreach (preg_split('/\R\R+/', $markdown) ?: [] as $block) {
            $block = trim($block);

            if ($block !== '' && ! str_starts_with($block, '#') && ! str_starts_with($block, '-') && ! str_starts_with($block, '|') && ! str_starts_with($block, '```')) {
                $text = trim((string) preg_replace(['/\[([^\]]+)\]\([^)]+\)/', '/[`*_]/', '/\s+/'], ['$1', '', ' '], $block));

                return Str::limit($text, 155, '…', preserveWords: true);
            }
        }

        return null;
    }

    private function html(string $markdown, string $path): string
    {
        $html = Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        // Section headings get the ids GitHub gives them, so links such as deployment.md#what-the-server-needs land.
        $html = (string) preg_replace_callback('~<h([2-4])>(.*?)</h\1>~s', static fn (array $m): string => '<h'.$m[1].' id="'.Str::slug(html_entity_decode(strip_tags($m[2]))).'">'.$m[2].'</h'.$m[1].'>', $html);

        // Code blocks get a bar with the language and a copy button (switched on by the page's script).
        $html = (string) preg_replace_callback('~<pre><code(?: class="language-([a-z0-9+-]+)")?>~', static fn (array $m): string => '<div class="nf-code" data-bs-theme="dark"><div class="nf-code__bar"><span class="nf-code__lang">'.($m[1] ?? '').'</span><button type="button" class="nf-code__copy" hidden>'.e(__('website.docs.copy')).'</button></div><pre tabindex="0"><code'.(isset($m[1]) ? ' class="language-'.$m[1].'"' : '').'>', $html);
        $html = str_replace('</code></pre>', '</code></pre></div>', $html);

        // Relative links to other pages (installation.md, ../deployment.md#what-the-server-needs) become site paths.
        return (string) preg_replace_callback('/href="([^":#?]+)\.md(#[^"]*)?"/', function (array $match) use ($path): string {
            $target = $this->resolve(str_contains($path, '/') ? dirname($path) : '', $match[1].'.md');

            return 'href="'.e($this->url($target)).($match[2] ?? '').'"';
        }, $html);
    }

    /**
     * The page's sections ("##" headings, with the ids given above), for the "On this page" list.
     *
     * @return list<array{id: string, title: string}>
     */
    private function headings(string $html): array
    {
        preg_match_all('~<h2 id="([^"]+)">(.*?)</h2>~s', $html, $matches, PREG_SET_ORDER);

        return array_map(static fn (array $m): array => ['id' => $m[1], 'title' => trim(html_entity_decode(strip_tags($m[2])))], $matches);
    }

    /** A link's target path, from the folder of the page it is on ("admin" + "../deployment.md" → "deployment"). */
    private function resolve(string $folder, string $link): string
    {
        $parts = $folder === '' ? [] : explode('/', $folder);

        foreach (explode('/', Str::beforeLast($link, '.md')) as $segment) {
            if ($segment === '..') {
                array_pop($parts);
            } elseif ($segment !== '.' && $segment !== '') {
                $parts[] = $segment;
            }
        }

        $target = implode('/', $parts);

        return $target === 'README' ? '' : (string) preg_replace('~/README$~', '', $target);
    }
}
