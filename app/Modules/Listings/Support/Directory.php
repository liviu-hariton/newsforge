<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Listings\Contracts\Listings;
use App\Modules\Listings\Data\EventSummary;
use App\Modules\Listings\Data\ListingLink;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingDecision;
use App\Modules\Listings\Models\ListingReport;
use App\Modules\Listings\Settings\ListingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class Directory implements Listings
{
    public function __construct(private ListingPages $pages, private ListingSettings $settings) {}

    public function upcomingEvents(?string $search = null, int $limit = 50): array
    {
        return array_values(Listing::query()->where('type', 'event')->whereIn('status', ['published', 'pending', 'awaiting_payment'])
            ->where(static fn (Builder $q): Builder => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when($search !== null && trim($search) !== '', static fn (Builder $q): Builder => $q->where('title', 'ilike', '%'.addcslashes(trim((string) $search), '%_\\').'%'))
            ->oldest('starts_at')->limit($limit)->get()
            ->map($this->summary(...))->all());
    }

    public function sections(string $locale): array
    {
        $sections = [];

        foreach (Listing::TYPES as $type) {
            if ($this->settings->shows($type)) {
                $sections[$type] = $this->pages->url($type, $locale);
            }
        }

        return $sections;
    }

    public function event(int $id): ?EventSummary
    {
        $event = Listing::query()->where('type', 'event')->find($id);

        return $event instanceof Listing ? $this->summary($event) : null;
    }

    public function published(string $locale): array
    {
        $links = [];

        foreach (Listing::query()->live()->where('locale', $locale)->whereIn('type', $this->settings->types)->with('media')->orderByDesc('published_at')->limit(10000)->get() as $listing) {
            $photo = $listing->getFirstMedia(Listing::PHOTOS);
            $links[] = new ListingLink($this->pages->show($listing), $listing->updated_at, $photo !== null && $photo->hasGeneratedConversion('large') ? [$photo->getUrl('large')] : []);
        }

        return $links;
    }

    public function moderationFigures(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $reports = ListingReport::query()->whereBetween('created_at', [$from, $to]);
        $decisions = ListingDecision::query()->whereBetween('created_at', [$from, $to]);
        $hours = (clone $reports)->whereNotNull('decided_at')->get(['created_at', 'decided_at'])
            ->map(static fn (ListingReport $r): float => $r->created_at->diffInMinutes($r->decided_at) / 60)->sort()->values();
        $count = static function (Builder $query, string $column): array {
            $counts = [];

            foreach ($query->toBase()->select([$column.' as k'])->selectRaw('count(*) as n')->groupBy($column)->get() as $row) {
                if (is_object($row) && is_scalar($row->k ?? null) && is_numeric($row->n ?? null)) {
                    $counts[(string) $row->k] = (int) $row->n;
                }
            }

            return $counts;
        };

        return [
            'listings_published' => Listing::query()->whereBetween('published_at', [$from, $to])->count(),
            'listing_notices' => (clone $reports)->count(),
            'listing_notices_by_category' => $count(clone $reports, 'category'),
            'listing_notices_by_outcome' => $count(clone $reports, 'status'),
            'listing_median_hours_to_decision' => $hours->isEmpty() ? null : round((float) $hours[intdiv($hours->count(), 2)], 1),
            'listings_refused' => (clone $decisions)->where('action', 'rejected')->count(),
            'listing_removals_after_notice' => (clone $decisions)->where('action', 'removed')->where('source', 'notice')->count(),
            'listing_removals_own_initiative' => (clone $decisions)->where('action', 'removed')->where('source', 'own')->count(),
            'listing_removals_by_ground' => $count((clone $decisions)->whereIn('action', ['removed', 'rejected']), 'ground'),
            'listing_removals_by_category' => $count((clone $decisions)->whereIn('action', ['removed', 'rejected']), 'category'),
            'listings_restored' => (clone $decisions)->where('action', 'restored')->count(),
            'listing_statements_of_reasons' => (clone $decisions)->whereIn('action', ['removed', 'rejected'])->whereNotNull('notified_at')->count(),
        ];
    }

    private function summary(Listing $event): EventSummary
    {
        $place = implode(', ', array_filter([$event->venue, $event->locality]));

        return new EventSummary($event->id, $event->title, Occurrences::next($event)['start'] ?? $event->starts_at, $place === '' ? null : $place, $this->pages->show($event), $event->isLive());
    }
}
