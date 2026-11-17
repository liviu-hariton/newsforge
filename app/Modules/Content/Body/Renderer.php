<?php

declare(strict_types=1);

namespace App\Modules\Content\Body;

use App\Modules\Media\Contracts\MediaLibrary;
use Illuminate\Contracts\View\Factory as Views;
use Tiptap\Editor;
use Tiptap\Extensions\StarterKit;
use Tiptap\Marks\Link;
use Tiptap\Marks\Subscript;
use Tiptap\Marks\Superscript;
use Tiptap\Nodes\Table;
use Tiptap\Nodes\TableCell;
use Tiptap\Nodes\TableHeader;
use Tiptap\Nodes\TableRow;

/**
 * Turns a stored body into HTML on the server. Standard blocks go through
 * tiptap-php; Newsforge's own blocks (image, gallery, embed, pull quote,
 * fact box) through Blade partials in resources/views/public/blocks. A
 * limit renders only the first blocks: the teaser readers without access get.
 */
final readonly class Renderer
{
    public function __construct(private MediaLibrary $media, private Views $views) {}

    /**
     * @param  array<mixed>|null  $doc
     */
    public function html(?array $doc, string $locale, ?int $limit = null): string
    {
        $blocks = Document::normalise($doc)['content'];

        if ($limit !== null) {
            $blocks = array_slice($blocks, 0, $limit);
        }

        $media = $this->media->many(Document::mediaIds(['content' => $blocks]), $locale);
        $editor = $this->editor();
        $html = '';

        foreach ($blocks as $block) {
            $type = $block['type'];
            $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];

            $html .= match ($type) {
                'nfImage' => $this->partial('image', ['media' => $media[is_int($attrs['mediaId'] ?? null) ? $attrs['mediaId'] : 0] ?? null, 'caption' => $attrs['caption'] ?? null, 'ratio' => $attrs['ratio'] ?? 'original']),
                'nfGallery' => $this->partial('gallery', ['items' => array_values(array_filter(array_map(static fn (mixed $id): mixed => $media[is_int($id) ? $id : 0] ?? null, is_array($attrs['mediaIds'] ?? null) ? $attrs['mediaIds'] : [])))]),
                'nfEmbed' => $this->partial('embed', ['url' => $attrs['url'] ?? '', 'provider' => $attrs['provider'] ?? '', 'title' => $attrs['title'] ?? null]),
                'nfPullquote' => $this->partial('pullquote', ['text' => $attrs['text'] ?? '', 'cite' => $attrs['cite'] ?? null]),
                'nfPoll' => $this->partial('poll', ['pollId' => is_int($attrs['pollId'] ?? null) ? $attrs['pollId'] : 0]),
                'nfFactbox' => $this->partial('factbox', ['title' => $attrs['title'] ?? null, 'html' => $this->html(['content' => is_array($block['content'] ?? null) ? $block['content'] : []], $locale)]),
                default => $editor->setContent(['type' => 'doc', 'content' => [$block]])->getHTML(),
            };
        }

        return $html;
    }

    /** @param array<mixed>|null $doc */
    public function blockCount(?array $doc): int
    {
        return count(Document::normalise($doc)['content']);
    }

    /** @param array<string, mixed> $data */
    private function partial(string $name, array $data): string
    {
        $view = match ($name) {
            'image' => 'public.blocks.image',
            'gallery' => 'public.blocks.gallery',
            'embed' => 'public.blocks.embed',
            'pullquote' => 'public.blocks.pullquote',
            'poll' => 'public.blocks.poll',
            default => 'public.blocks.factbox',
        };

        return $this->views->make($view, $data)->render();
    }

    private function editor(): Editor
    {
        return new Editor([
            'extensions' => [
                new StarterKit(['codeBlock' => false, 'code' => false]),
                new Link(['HTMLAttributes' => ['rel' => 'noopener', 'target' => null]]),
                new Superscript,
                new Subscript,
                new Table,
                new TableRow,
                new TableHeader,
                new TableCell,
            ],
        ]);
    }
}
