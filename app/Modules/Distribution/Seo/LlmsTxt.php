<?php

declare(strict_types=1);

namespace App\Modules\Distribution\Seo;

use App\Modules\Content\Contracts\Pages;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\Terms;

/**
 * llms.txt: a short Markdown description of the newsroom for AI assistants,
 * with its sections, its standards and where the rest lives. Ignored by
 * Google Search; read by some assistants.
 */
final readonly class LlmsTxt
{
    public function __construct(private Newsroom $newsroom, private Terms $terms, private Pages $pages, private Editions $editions) {}

    public function text(): string
    {
        $locale = $this->editions->default();
        $identity = $this->newsroom->identity($locale);
        $lines = ['# '.$identity->name, ''];

        if ($identity->tagline) {
            $lines[] = '> '.$identity->tagline;
            $lines[] = '';
        }

        $lines[] = (string) __('distribution.llms.about', ['name' => $identity->name, 'url' => url('/')]);
        $lines[] = '';
        $lines[] = (string) __('distribution.llms.markdown');

        $sections = array_values(array_filter($this->terms->categoryTree($locale), static fn (array $row): bool => $row['depth'] === 0));

        if ($sections !== []) {
            $lines[] = '';
            $lines[] = '## '.__('distribution.llms.sections');
            $lines[] = '';
            foreach ($sections as $row) {
                $lines[] = '- ['.$row['term']->name.']('.$row['term']->url.')'.($row['term']->description ? ': '.$row['term']->description : '');
            }
        }

        $trust = $this->pages->trustLinks($locale);

        if ($trust !== []) {
            $lines[] = '';
            $lines[] = '## '.__('distribution.llms.standards');
            $lines[] = '';
            foreach ($trust as $link) {
                $lines[] = '- ['.$link['title'].']('.$link['url'].')';
            }
        }
        $lines[] = '';
        $lines[] = '## '.__('distribution.llms.more');
        $lines[] = '';
        $lines[] = '- ['.__('distribution.llms.sitemap').']('.url('sitemap.xml').')';
        $lines[] = '- [RSS]('.url('feed').')';

        return implode("\n", $lines)."\n";
    }
}
