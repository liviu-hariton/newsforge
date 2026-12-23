<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Distribution\Contracts\StructuredData;
use App\Modules\Distribution\Data\EventMarkup;
use App\Modules\Distribution\Data\JobMarkup;
use App\Modules\Distribution\Data\PostalAddress;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingCategory;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\Calendar;
use App\Modules\Listings\Support\ListingPages;
use App\Modules\Listings\Support\Occurrences;
use App\Modules\Listings\Support\Photos;
use App\Modules\Listings\Support\Plans;
use App\Modules\Listings\Support\Text;
use App\Modules\Planning\Contracts\EventCoverage;
use App\Modules\Platform\Contracts\Editions;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The public listings (PLAN › Listings): the upcoming events (as a list or a
 * month), the classifieds and the jobs, each with its own page. Server-
 * rendered; lists are paginated with self-referencing canonicals, filtered
 * views are noindex,follow. Only published listings are shown; an ended event
 * stays readable (its coverage links to it) but leaves the index.
 */
final readonly class BrowseController
{
    public const int PER_PAGE = 20;

    public function __construct(private ListingPages $pages, private ListingSettings $settings, private Editions $editions, private Plans $plans) {}

    public function index(Request $request): Response
    {
        [$type, $locale] = $this->resolve($request);
        $categories = ListingCategory::query()->where('type', $type)->orderBy('position')->orderBy('id')->get();
        $category = $request->filled('category') ? $categories->firstWhere('slug', $request->string('category')->value()) : null;
        $search = $request->filled('q') ? mb_substr($request->string('q')->trim()->value(), 0, 100) : null;
        $page = max(1, $request->integer('page', 1));
        $base = $this->pages->url($type, $locale);
        $filters = array_filter($request->only(['category', 'q', 'when', 'offer', 'employment', 'month']), static fn (mixed $v): bool => is_string($v) && $v !== '');

        $query = Listing::query()->live()->where('type', $type)->where('locale', $locale)->with(['category', 'media'])
            ->when($category instanceof ListingCategory, static fn (Builder $q): Builder => $q->where('category_id', $category?->id))
            ->when($search !== null, static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q->where('title', 'ilike', '%'.addcslashes((string) $search, '%_\\').'%')->orWhere('body', 'ilike', '%'.addcslashes((string) $search, '%_\\').'%')));

        $month = null;
        $rows = [];
        $total = 0;

        if ($type === 'event') {
            $month = $this->month($request);
            $events = $query->where('expires_at', '>', now())->get();

            if ($month instanceof CarbonImmutable) {
                $calendar = Calendar::month($events, $month);
            } else {
                [$from, $to] = $this->window($request->string('when')->value());
                $rows = $this->upcoming($events, $from, $to);
                $total = count($rows);
                $rows = array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
            }
        } else {
            $query->when($type === 'classified' && in_array($request->string('offer')->value(), Listing::OFFERS, true), static fn (Builder $q): Builder => $q->where('offer', $request->string('offer')->value()))
                ->when($type === 'job' && in_array($request->string('employment')->value(), Listing::EMPLOYMENT, true), static fn (Builder $q): Builder => $q->where('employment', $request->string('employment')->value()));
            $total = (clone $query)->count();
            $rows = $query->orderByRaw('CASE WHEN featured_until > now() THEN 0 ELSE 1 END')->orderByDesc('published_at')->orderByDesc('id')
                ->offset(($page - 1) * self::PER_PAGE)->limit(self::PER_PAGE)->get()
                ->map(static fn (Listing $listing): array => ['listing' => $listing, 'start' => null, 'end' => null])->all();
        }

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        abort_if($page > $pages && ! $month instanceof CarbonImmutable, 404);
        $canonical = $base.($page > 1 ? '?page='.$page : '');
        $title = (string) __('listings.public.titles.'.$type);
        $alternates = [];

        foreach ($this->editions->enabled() as $edition) {
            $alternates[$edition] = $this->pages->url($type, $edition);
        }

        return response()->view('listings.public.index', [
            'type' => $type,
            'locale' => $locale,
            'listingPages' => $this->pages,
            'title' => $title,
            'rows' => $rows,
            'calendar' => $calendar ?? null,
            'month' => $month,
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'filters' => $filters,
            'page' => $page,
            'pages' => $pages,
            'base' => $base,
            'canonical' => $filters === [] ? $canonical : null,
            'robots' => $filters === [] ? null : 'noindex, follow',
            'alternates' => $filters === [] && $page === 1 ? $alternates : [],
            'submit' => $this->plans->postUrl($type, $locale),
            'jsonLd' => resolve(StructuredData::class)->collection($title, $base, (string) __('listings.public.intros.'.$type)),
        ]);
    }

    public function show(Request $request, EventCoverage $coverage, Articles $articles, ReaderAccounts $readers): Response|RedirectResponse
    {
        [$type, $locale] = $this->resolve($request);
        $key = $request->route('key');
        $listing = Listing::query()->with(['category', 'media'])->where('type', $type)->find((int) (is_string($key) ? strtok($key, '-') : 0));
        abort_unless($listing instanceof Listing, 404);

        $canonical = $this->pages->show($listing);

        if ($request->url() !== $canonical) {
            return redirect()->to($canonical, 301);
        }

        $reader = $request->hasSession() ? $readers->current() : null;
        $staff = auth('web')->user();
        $guest = $listing->isGuest() && $request->hasSession() && $request->session()->get('listing_preview.'.$listing->id) === true;
        $preview = ! $listing->isLive() && ($guest || ($reader instanceof ReaderView && $reader->id === $listing->reader_id) || ($staff instanceof User && $staff->canAny([Permission::ListingsModerate->value, Permission::ListingsManage->value])));
        $ended = $listing->type === 'event' && $listing->status === 'expired';

        if (! $listing->isLive() && ! $ended && ! $preview) {
            return response()->view('listings.public.gone', ['listing' => $listing, 'locale' => $locale, 'list' => $this->pages->url($type, $locale)], 410);
        }

        $photos = Photos::of($listing);
        $trail = [['name' => (string) __('listings.public.titles.'.$type), 'url' => $this->pages->url($type, $locale)]];
        $next = $type === 'event' ? Occurrences::next($listing) : null;
        $jsonLd = [];

        if ($listing->isLive() && $type === 'event' && $listing->starts_at !== null) {
            $jsonLd = resolve(StructuredData::class)->event($this->eventMarkup($listing, $canonical, $next, $photos, $trail));
        } elseif ($listing->isLive() && $type === 'job') {
            $jsonLd = resolve(StructuredData::class)->jobPosting($this->jobMarkup($listing, $canonical, $photos, $trail));
        }

        return response()->view('listings.public.show', [
            'listing' => $listing,
            'type' => $type,
            'locale' => $locale,
            'canonical' => $canonical,
            'robots' => $listing->isLive() ? null : 'noindex, follow',
            'preview' => $preview && ! $listing->isLive() && ! $ended,
            'ended' => $ended,
            'photos' => $photos,
            'next' => $next,
            'dates' => $type === 'event' && $listing->recurrence !== null ? array_slice(Occurrences::between($listing, CarbonImmutable::now(), CarbonImmutable::now()->addYear()), 0, 8) : [],
            'coverage' => $type === 'event' ? $articles->many($coverage->articleIds($listing->id)) : [],
            'list' => $this->pages->url($type, $locale),
            'contact' => $this->pages->show($listing, '/contact'),
            'ics' => $this->pages->show($listing, '.ics'),
            'report' => route('listings.report', $listing->id),
            'jsonLd' => $jsonLd,
        ])->header('Cache-Control', $preview ? 'no-store' : 'private, no-cache'); // the contact form carries the session's CSRF token and the reader's name and e-mail: never for a shared cache
    }

    /** The event for a calendar app (RFC 5545), repeating as it does on the site. */
    public function calendar(Request $request): Response
    {
        [, $locale] = $this->resolve($request);
        $key = $request->route('key');
        $event = Listing::query()->live()->where('type', 'event')->find((int) (is_string($key) ? strtok($key, '-') : 0));
        abort_unless($event instanceof Listing && $event->starts_at !== null, 404);

        return response(Calendar::ics($event, $this->pages->show($event), $request->getHost(), $locale), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$event->slug.'.ics"',
        ]);
    }

    /** @return array{0: string, 1: string} the type and the edition */
    private function resolve(Request $request): array
    {
        $type = $request->route('type');
        $type = is_string($type) && in_array($type, Listing::TYPES, true) ? $type : 'event';
        $locale = $this->pages->locale($request);
        abort_unless($this->settings->shows($type), 404);

        return [$type, $locale];
    }

    private function month(Request $request): ?CarbonImmutable
    {
        $month = $request->string('month')->value();

        if (preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/', $month) !== 1) {
            return null;
        }

        return CarbonImmutable::parse($month.'-01', config()->string('app.timezone'))->startOfMonth();
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function window(string $when): array
    {
        $now = CarbonImmutable::now(config()->string('app.timezone'));

        return match ($when) {
            'today' => [$now, $now->endOfDay()],
            'weekend' => [$now->isWeekend() ? $now : $now->next(CarbonImmutable::SATURDAY)->startOfDay(), ($now->isSunday() ? $now : $now->next(CarbonImmutable::SUNDAY))->endOfDay()],
            'week' => [$now, $now->addDays(7)->endOfDay()],
            'month' => [$now, $now->addDays(30)->endOfDay()],
            default => [$now, $now->addYears(2)],
        };
    }

    /**
     * Each event once, at its next date in the window, soonest first; featured ones lead.
     *
     * @param  Collection<int, Listing>  $events
     * @return list<array{listing: Listing, start: CarbonImmutable, end: CarbonImmutable|null}>
     */
    private function upcoming(Collection $events, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = [];

        foreach ($events as $event) {
            $first = Occurrences::between($event, $from, $to)[0] ?? null;

            if ($first !== null) {
                $rows[] = ['listing' => $event, ...$first];
            }
        }

        usort($rows, static fn (array $a, array $b): int => [$b['listing']->isFeatured(), $a['start']->getTimestamp()] <=> [$a['listing']->isFeatured(), $b['start']->getTimestamp()]);

        return $rows;
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable|null}|null  $next
     * @param  list<array{id: int, thumb: string|null, card: string|null, large: string|null}>  $photos
     * @param  list<array{name: string, url: string|null}>  $trail
     */
    private function eventMarkup(Listing $event, string $url, ?array $next, array $photos, array $trail): EventMarkup
    {
        return new EventMarkup(
            name: $event->title,
            url: $url,
            description: $event->body,
            start: $next['start'] ?? $event->starts_at ?? CarbonImmutable::now(),
            end: $next !== null ? $next['end'] : $event->ends_at,
            allDay: $event->all_day,
            online: $event->online,
            onlineUrl: $event->online_url,
            venue: $event->venue,
            address: new PostalAddress($event->street, $event->locality, $event->region, $event->country),
            latitude: $event->latitude === null ? null : (float) $event->latitude,
            longitude: $event->longitude === null ? null : (float) $event->longitude,
            organiser: $event->organiser,
            organiserUrl: $event->organiser_url,
            price: $event->money($event->price),
            ticketUrl: $event->ticket_url,
            images: array_values(array_filter(array_map(static fn (array $p): ?string => $p['large'], $photos))),
            trail: $trail,
            repeatFrequency: match ($event->recurrence) {
                'weekly' => 'P1W',
                'monthly' => 'P1M',
                default => null,
            },
            repeatUntil: $event->recurrence_until,
        );
    }

    /**
     * @param  list<array{id: int, thumb: string|null, card: string|null, large: string|null}>  $photos
     * @param  list<array{name: string, url: string|null}>  $trail
     */
    private function jobMarkup(Listing $job, string $url, array $photos, array $trail): JobMarkup
    {
        $until = $job->deadline?->endOfDay();

        return new JobMarkup(
            title: $job->title,
            url: $url,
            descriptionHtml: Text::html($job->body)->toHtml(),
            posted: $job->published_at ?? $job->created_at,
            validThrough: $until !== null && $job->expires_at !== null ? $until->min($job->expires_at) : ($until ?? $job->expires_at),
            employer: (string) $job->employer,
            employerUrl: $job->employer_url,
            employerLogo: $photos[0]['thumb'] ?? null,
            employmentType: match ($job->employment) {
                'full_time' => 'FULL_TIME',
                'part_time' => 'PART_TIME',
                'contract' => 'CONTRACTOR',
                'temporary' => 'TEMPORARY',
                'internship' => 'INTERN',
                'volunteer' => 'VOLUNTEER',
                default => null,
            },
            remote: $job->online,
            address: new PostalAddress($job->street, $job->locality, $job->region, $job->country),
            salaryMin: $job->money($job->price),
            salaryMax: $job->money($job->price_max),
            salaryUnit: $job->price_unit === null ? null : strtoupper($job->price_unit),
            directApply: $job->apply_url === null,
            identifier: 'J-'.$job->id,
            trail: $trail,
        );
    }
}
