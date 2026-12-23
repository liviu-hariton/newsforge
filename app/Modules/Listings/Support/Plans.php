<?php

declare(strict_types=1);

namespace App\Modules\Listings\Support;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Data\Author;
use App\Modules\Listings\Data\ListingOffer;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPlan;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\MembershipView;
use Illuminate\Database\Eloquent\Builder;

/**
 * The plans an author can choose from: the ones open to them, at their
 * price. A plan that costs something is offered only while a card processor
 * is on, so nothing is approved that nobody can pay for.
 */
final readonly class Plans
{
    /** States that count towards a plan's limit per person. */
    private const array ACTIVE = ['pending', 'awaiting_payment', 'published'];

    public function __construct(
        private ListingSettings $settings,
        private Payments $payments,
        private Memberships $memberships,
        private ReaderAccounts $readers,
        private ListingPages $pages,
    ) {}

    public function author(ReaderView $reader): Author
    {
        return new Author($reader->id, mb_strtolower($reader->email), $reader->name, $this->memberships->activeFor($reader->id) instanceof MembershipView);
    }

    /**
     * What this author can choose now (null: someone without an account who has not said who they are yet).
     *
     * @return list<ListingOffer>
     */
    public function offers(string $type, ?Author $author, string $locale, ?Listing $renewing = null): array
    {
        $member = $author instanceof Author && $author->member;
        $audiences = ['everyone', ...($author?->readerId !== null ? ['accounts'] : []), ...($member ? ['members'] : [])];
        $payable = $this->payments->available();
        $offers = [];

        foreach ($this->active($type)->whereIn('audience', $audiences)->orderBy('position')->orderBy('id')->get() as $plan) {
            $price = $plan->priceFor($member);

            if ($price->isPositive() && ! $payable) {
                continue;
            }

            $regular = $plan->priceFor(false);
            $offers[] = new ListingOffer(
                id: $plan->id,
                name: $plan->nameIn($locale),
                description: $plan->descriptionIn($locale),
                price: $price,
                regularPrice: $regular->isGreaterThan($price) ? $regular : null,
                terms: $plan->terms(),
                maxActive: $plan->max_active,
                suggested: $plan->is_featured,
                full: $author instanceof Author && $this->full($plan, $author, $renewing),
            );
        }

        return $offers;
    }

    /** Whether an account would open more plans than someone without one sees. */
    public function moreWithAccount(string $type): bool
    {
        return $this->readers->enabled() && $this->active($type)->where(static fn (Builder $q): Builder => $q->whereIn('audience', ['accounts', 'members'])->orWhereNotNull('member_price'))->exists();
    }

    /** Whether the author already has as many listings on the plan as it allows, not counting this one. */
    public function full(ListingPlan $plan, Author $author, ?Listing $except = null): bool
    {
        if ($plan->max_active === null) {
            return false;
        }

        return Listing::query()->where('plan_id', $plan->id)->whereIn('status', self::ACTIVE)
            ->where(static fn (Builder $q): Builder => $q->where('author_email', $author->email)
                ->when($author->readerId !== null, static fn (Builder $q): Builder => $q->orWhere('reader_id', $author->readerId)))
            ->when($except instanceof Listing, static fn (Builder $q): Builder => $q->whereKeyNot($except?->id))
            ->count() >= $plan->max_active;
    }

    /** Where someone goes to post this type (null when the public cannot, or there is no plan to choose). */
    public function postUrl(string $type, string $locale): ?string
    {
        if (! $this->settings->readersMay($type) || (! $this->settings->guestsMay($type) && ! $this->readers->enabled()) || ! $this->active($type)->exists()) {
            return null;
        }

        // The page for everyone sends signed-in readers on to their account.
        return $this->settings->guestsMay($type) ? $this->pages->guestForm($type, $locale) : $this->pages->url('account', $locale, 'new/'.$type);
    }

    /** @return Builder<ListingPlan> */
    private function active(string $type): Builder
    {
        return ListingPlan::query()->where('type', $type)->where('is_active', true);
    }
}
