<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Modules\Content\Contracts\Pages;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

/**
 * What every public page's header and footer need: the newsroom, the
 * editions, the sections menu and the trust links. Read through the modules'
 * contracts once per request.
 */
final class PublicChrome
{
    /** @var array<string, mixed>|null */
    private ?array $data = null;

    public function __construct(
        private readonly Newsroom $newsroom,
        private readonly Editions $editions,
        private readonly Terms $terms,
        private readonly Pages $pages,
    ) {}

    public function compose(View $view): void
    {
        $view->with('site', $this->data ??= $this->build());
    }

    /** @return array<string, mixed> */
    private function build(): array
    {
        $locale = $this->editions->current();
        $now = CarbonImmutable::now()->locale($locale);
        $sections = array_values(array_filter($this->terms->categoryTree($locale), static fn (array $row): bool => $row['depth'] === 0));

        return [
            'newsroom' => $this->newsroom->identity(),
            'locale' => $locale,
            'editions' => $this->editions->enabled(),
            'home' => url($this->editions->prefix($locale) ?: '/'),
            'homes' => array_combine($this->editions->enabled(), array_map(fn (string $edition): string => url($this->editions->prefix($edition) ?: '/'), $this->editions->enabled())),
            'sections' => array_slice(array_map(static fn (array $row): TermData => $row['term'], $sections), 0, 10),
            'trust' => $this->pages->trustLinks($locale),
            'today' => $now instanceof CarbonImmutable ? $now->isoFormat('dddd, D MMMM YYYY') : '',
        ];
    }
}
