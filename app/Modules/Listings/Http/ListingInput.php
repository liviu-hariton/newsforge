<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http;

use App\Modules\Listings\Data\ListingOffer;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingForm;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Checks what an author sends, the same from an account and without one: the plan, the listing, its photos, who pays. */
final class ListingInput
{
    /**
     * The plan chosen on the form (the only one there is needs no choosing) and, when it costs something, the
     * author's request that it starts as soon as it is paid (Directive 2011/83, Art. 16).
     *
     * @param  list<ListingOffer>  $offers
     */
    public static function offer(Request $request, array $offers): ListingOffer
    {
        $wanted = $request->input('plan');
        $offer = count($offers) === 1 && $wanted === null ? $offers[0] : null;

        foreach ($offers as $candidate) {
            if (is_numeric($wanted) && $candidate->id === (int) $wanted) {
                $offer = $candidate;
            }
        }

        if (! $offer instanceof ListingOffer) {
            throw ValidationException::withMessages(['plan' => __('listings.form.choose_plan')]);
        }

        if ($offer->full) {
            throw ValidationException::withMessages(['plan' => trans_choice('listings.form.plan_full', (int) $offer->maxActive, ['count' => (int) $offer->maxActive])]);
        }

        if ($offer->isPaid()) {
            $request->validate([
                'start_now' => ['accepted'],
                'billing' => ['nullable', 'array'],
                'billing.*' => ['nullable', 'string', 'max:200'],
                'billing.tax_id' => ['nullable', 'required_with:billing.company', 'string', 'max:20'],
                'billing.company' => ['nullable', 'required_with:billing.tax_id', 'string', 'max:200'],
            ], ['start_now.accepted' => __('listings.form.start_now_needed')], [
                'billing.company' => mb_strtolower((string) __('membership.join.billing.company')),
                'billing.tax_id' => mb_strtolower((string) __('membership.join.billing.tax_id')),
            ]);
        }

        return $offer;
    }

    /** @param int $photos how many more photos it may take */
    public static function listing(Request $request, string $type, int $photos): void
    {
        // A robot fills the hidden field.
        if ($request->filled('website')) {
            throw ValidationException::withMessages(['title' => __('listings.form.refused')]);
        }

        $request->validate([
            ...ListingForm::rules($type),
            'photos' => ['nullable', 'array', 'max:'.max(0, $photos)],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:8192', 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'],
            'remove_photos' => ['nullable', 'array'],
            'rules' => ['accepted'],
        ], [], [...ListingForm::attributes(), 'photos' => mb_strtolower((string) __('listings.fields.photos')), 'rules' => mb_strtolower((string) __('listings.form.rules_short'))]);
    }

    /** How many photos the listing keeps once the ticked ones are gone. */
    public static function kept(Request $request, Listing $listing): int
    {
        $removed = array_map(static fn (mixed $id): string => is_scalar($id) ? (string) $id : '', (array) $request->input('remove_photos', []));

        return $listing->getMedia(Listing::PHOTOS)->reject(static fn (Media $m): bool => in_array((string) $m->id, $removed, true))->count();
    }

    /** @return array<string, string>|null the company the invoice is made out to, when one was given */
    public static function billing(Request $request): ?array
    {
        $billing = array_filter(array_map(static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null, array_intersect_key((array) $request->input('billing', []), array_flip(['company', 'tax_id', 'registration', 'street', 'locality', 'county']))));

        return isset($billing['company']) ? $billing : null;
    }
}
