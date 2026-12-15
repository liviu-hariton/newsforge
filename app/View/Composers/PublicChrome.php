<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Distribution\Contracts\TdmPolicy;
use App\Modules\Engagement\Contracts\QuestionPage;
use App\Modules\Fronts\Contracts\SiteChrome;
use App\Modules\Fronts\Data\MenuLink;
use App\Modules\Listings\Contracts\Listings;
use App\Modules\Newsletters\Contracts\NewsletterPages;
use App\Modules\Platform\Contracts\Consent;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\Newsroom;
use App\Modules\Push\Contracts\PushPage;
use App\Modules\Search\Contracts\SearchPages;
use App\Modules\Submissions\Contracts\SubmissionPage;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Tips\Contracts\TipPage;
use App\View\Components\ConsentBanner;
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
        private readonly SiteChrome $chrome,
        private readonly TdmPolicy $tdm,
        private readonly SearchPages $search,
        private readonly TipPage $tips,
        private readonly QuestionPage $questions,
        private readonly SubmissionPage $photos,
        private readonly ReaderAccounts $readers,
        private readonly ReaderPages $readerPages,
        private readonly NewsletterPages $newsletters,
        private readonly Listings $listings,
    ) {}

    public function compose(View $view): void
    {
        // The reader is read on every render, never kept with the rest: under a long-running server
        // one request's reader must not reach the next.
        // An error page still renders when the newsroom cannot be read (the database is down, the
        // install has not run): the layout then leaves out the header and footer.
        $this->data ??= rescue(fn (): array => $this->build(), [], report: true);

        $view->with('site', [
            ...$this->data,
            'reader' => $this->data !== [] && request()->hasSession() ? rescue(fn (): ?ReaderView => $this->readers->current()) : null,
            'consent' => rescue(static fn (): array => resolve(Consent::class)->grantedPurposes(), [], report: false),
            // Read on every render too: switching the Push service on shows the button at once.
            'push' => $this->data !== [] ? rescue(static fn (): ?array => resolve(PushPage::class)->forPage(), null, report: true) : null,
        ]);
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
            'menu' => $this->chrome->menu('main', $locale) ?? array_slice(array_map(static fn (array $row): MenuLink => new MenuLink($row['term']->name, (string) $row['term']->url), $sections), 0, 10),
            'footerMenu' => $this->chrome->menu('footer', $locale) ?? [],
            'banner' => $this->chrome->banner($locale),
            'search' => $this->search->url($locale),
            'corrections' => $this->pages->correctionsUrl($locale),
            'tips' => $this->tips->url($locale),
            'questions' => $this->questions->url($locale),
            'photos' => $this->photos->url($locale),
            'listings' => $this->listings->sections($locale),
            // No sign-in link (and no account pages) while the newsroom has reader accounts off.
            'account' => $this->readers->enabled() ? $this->readerPages->url('account', $locale) : null,
            'newsletters' => $this->newsletters->available($locale) ? $this->newsletters->url($locale) : null,
            'signIn' => $this->readers->enabled() ? $this->readerPages->url('login', $locale) : null,
            'cookies' => ConsentBanner::settingsUrl($locale),
            'tdmReserved' => $this->tdm->reserved(),
            'tdmPolicy' => $this->tdm->policyUrl(),
            'trust' => $this->pages->trustLinks($locale),
            'today' => $now instanceof CarbonImmutable ? $now->isoFormat('dddd, D MMMM YYYY') : '',
        ];
    }
}
