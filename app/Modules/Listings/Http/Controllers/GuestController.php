<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Actions\ConfirmListing;
use App\Modules\Listings\Actions\PayOrder;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Actions\RenewListing;
use App\Modules\Listings\Actions\ReviseListing;
use App\Modules\Listings\Actions\SubmitListing;
use App\Modules\Listings\Actions\WithdrawListing;
use App\Modules\Listings\Data\Author;
use App\Modules\Listings\Http\ListingInput;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\GuestLinks;
use App\Modules\Listings\Support\ListingForm;
use App\Modules\Listings\Support\ListingPages;
use App\Modules\Listings\Support\Photos;
use App\Modules\Listings\Support\Plans;
use App\Modules\Membership\Contracts\Invoices;
use App\Modules\Membership\Data\InvoiceFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Posting without an account, where the newsroom allows it: the form, then
 * the listing's private page, from the link in its e-mails, where the author
 * confirms their address, edits, pays, renews and withdraws. The link is the
 * proof; there is nothing to sign in to. Never indexed, never cached.
 */
final readonly class GuestController
{
    /** Listings one address may send in an hour: each one e-mails it. */
    private const int PER_ADDRESS = 3;

    public function __construct(private ListingPages $pages, private ListingSettings $settings, private Plans $plans, private GuestLinks $links, private ReaderAccounts $readers) {}

    public function create(Request $request): Response|RedirectResponse
    {
        [$type, $locale] = $this->resolve($request);
        $account = $this->readers->enabled() ? $this->pages->url('account', $locale, 'new/'.$type) : null;

        if ($account !== null && $this->readers->current() instanceof ReaderView) {
            return redirect()->to($account);
        }

        return $this->page('listings.public.guest-form', [
            'locale' => $locale,
            'title' => __('listings.account.new_titles.'.$type),
            'listing' => new Listing(['type' => $type, 'locale' => $locale, 'country' => 'RO']),
            'type' => $type,
            'categories' => ListingForm::categories($type, $locale),
            'photos' => [],
            'photoLimit' => $this->settings->photos($type),
            'offers' => $this->plans->offers($type, null, $locale),
            'more' => $this->plans->moreWithAccount($type),
            'account' => $account,
            'action' => $this->pages->guestForm($type, $locale),
            'back' => $this->pages->url($type, $locale),
        ]);
    }

    public function store(Request $request, SubmitListing $submit): RedirectResponse
    {
        [$type, $locale] = $this->resolve($request);

        if ($this->readers->current() instanceof ReaderView) {
            return redirect()->to($this->pages->url('account', $locale, 'new/'.$type));
        }

        $offers = $this->plans->offers($type, null, $locale);
        $offer = ListingInput::offer($request, $offers);
        ListingInput::listing($request, $type, $offer->terms->photos);
        $author = new Author(null, $request->string('contact_email')->trim()->lower()->value(), $request->string('contact_name')->trim()->value());

        if (! RateLimiter::attempt('listing-guest:'.$author->email, self::PER_ADDRESS, static fn (): bool => true, 3600)) {
            throw ValidationException::withMessages(['contact_email' => __('listings.guest.too_many')]);
        }

        $submit->handle($type, $locale, $author, $offer, ListingForm::values($request, $type), (array) $request->file('photos', []), $offer->isPaid() ? ListingInput::billing($request) : null);

        return redirect()->to($this->pages->guestForm($type, $locale))->with('listing_sent_to', $author->email);
    }

    /** New links by e-mail, for someone who lost theirs; the answer is the same whether or not there are listings. */
    public function sendLinks(Request $request): RedirectResponse
    {
        $request->validateWithBag('listing_links', ['link_email' => ['required', 'email:rfc', 'max:190']], [], ['link_email' => mb_strtolower((string) __('audience.fields.email'))]);
        $email = $request->string('link_email')->trim()->lower()->value();

        if (RateLimiter::attempt('listing-links:'.$email, 1, static fn (): bool => true, 600)) {
            $this->links->send($email);
        }

        return back()->with('listing_status', __('listings.guest.links_sent'));
    }

    public function show(Request $request, Publication $publication, Invoices $invoices): Response|RedirectResponse
    {
        $listing = $this->listing($request);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        // The author may look at the listing's own page before it is up, in this browser.
        $request->session()->put('listing_preview.'.$listing->id, true);

        return $this->page('listings.public.manage', [
            'locale' => $listing->locale,
            'title' => __($listing->status === 'unconfirmed' ? 'listings.guest.confirm_title' : 'listings.guest.manage_title'),
            'listing' => $listing->load(['decisions', 'orders', 'plan']),
            'listingPages' => $this->pages,
            'renewable' => $publication->renewable($listing),
            'manage' => $this->links->url($listing),
            'invoices' => $invoices->issuedFor(ListingOrder::PAYABLE, array_values(array_filter($listing->orders->modelKeys(), is_int(...)))),
            'again' => $this->plans->postUrl($listing->type, $listing->locale),
        ]);
    }

    public function confirm(Request $request, ConfirmListing $confirm): RedirectResponse
    {
        $listing = $this->listing($request);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        return $confirm->handle($listing) ? $this->back($listing, 'listings.guest.confirmed') : $this->refuse($listing, 'listings.guest.plan_full');
    }

    public function edit(Request $request): Response|RedirectResponse
    {
        $listing = $this->listing($request, ReviseListing::EDITABLE);

        return $listing instanceof Listing ? $this->page('listings.public.guest-form', [
            'locale' => $listing->locale,
            'title' => __('listings.account.edit_title'),
            'listing' => $listing,
            'type' => $listing->type,
            'categories' => ListingForm::categories($listing->type, $listing->locale),
            'photos' => Photos::of($listing),
            'photoLimit' => $listing->photo_limit ?? $this->settings->photos($listing->type),
            'offers' => [],
            'more' => false,
            'account' => null,
            'action' => $this->links->url($listing),
            'back' => $this->links->url($listing),
        ]) : $listing;
    }

    public function update(Request $request, ReviseListing $revise): RedirectResponse
    {
        $listing = $this->listing($request, ReviseListing::EDITABLE);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        $request->merge(['contact_email' => $listing->author_email]);
        ListingInput::listing($request, $listing->type, ($listing->photo_limit ?? $this->settings->photos($listing->type)) - ListingInput::kept($request, $listing));
        $revise->handle($listing, ListingForm::values($request, $listing->type), (array) $request->file('photos', []), (array) $request->input('remove_photos', []));

        return $this->back($listing, 'listings.account.edited');
    }

    public function pay(Request $request, PayOrder $pay): Response|RedirectResponse
    {
        $listing = $this->listing($request, ['awaiting_payment', 'published', 'expired']);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        $order = $listing->toPay();
        abort_unless($order instanceof ListingOrder, 409);

        return $this->start($pay, $order, $listing);
    }

    public function renewal(Request $request, Publication $publication): Response|RedirectResponse
    {
        $listing = $this->listing($request, ['published', 'expired']);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        abort_unless($publication->renewable($listing), 409);

        return $this->page('listings.public.guest-renew', [
            'locale' => $listing->locale,
            'title' => __('listings.renew.title'),
            'listing' => $listing,
            'type' => $listing->type,
            'offers' => $this->plans->offers($listing->type, $this->author($listing), $listing->locale, $listing),
            'action' => $this->links->url($listing, 'renew'),
            'back' => $this->links->url($listing),
        ]);
    }

    public function renew(Request $request, Publication $publication, RenewListing $renew, PayOrder $pay): Response|RedirectResponse
    {
        $listing = $this->listing($request, ['published', 'expired']);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        abort_unless($publication->renewable($listing), 409);
        $offer = ListingInput::offer($request, $this->plans->offers($listing->type, $this->author($listing), $listing->locale, $listing));
        $order = $renew->handle($listing, $offer, $offer->isPaid() ? ListingInput::billing($request) : null);

        return $order instanceof ListingOrder ? $this->start($pay, $order, $listing) : $this->back($listing, 'listings.account.renewed');
    }

    public function withdraw(Request $request, WithdrawListing $withdraw): RedirectResponse
    {
        $listing = $this->listing($request, WithdrawListing::WITHDRAWABLE);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        $withdraw->handle($listing);

        return $listing->exists ? $this->back($listing, 'listings.account.withdrawn') : redirect()->to($this->pages->url($listing->type, $listing->locale))->with('listing_status', __('listings.guest.deleted'));
    }

    /** The invoice for something paid on this listing; there is no account to find it in. */
    public function invoice(Request $request, Invoices $invoices): Response|RedirectResponse
    {
        $listing = $this->listing($request);

        if (! $listing instanceof Listing) {
            return $listing;
        }

        $id = $request->route('invoice');
        $file = $invoices->file(is_numeric($id) ? (int) $id : 0, ListingOrder::PAYABLE, array_values(array_filter($listing->orders->modelKeys(), is_int(...))));
        abort_unless($file instanceof InvoiceFile, 404);

        return $file->download();
    }

    private function start(PayOrder $pay, ListingOrder $order, Listing $listing): Response|RedirectResponse
    {
        try {
            $start = $pay->handle($order, $this->author($listing), $listing->locale, $this->links->url($listing));
        } catch (RuntimeException) {
            return $this->refuse($listing, 'listings.payment.not_started');
        }

        return $start->redirectUrl !== null ? redirect()->away($start->redirectUrl) : response((string) $start->html)->header('Cache-Control', 'no-store');
    }

    private function author(Listing $listing): Author
    {
        return new Author(null, (string) $listing->author_email, $listing->contact_name);
    }

    private function back(Listing $listing, string $message): RedirectResponse
    {
        return redirect()->to($this->links->url($listing))->with('reader_status', __($message));
    }

    private function refuse(Listing $listing, string $message): RedirectResponse
    {
        return redirect()->to($this->links->url($listing))->withErrors(['listing' => __($message)]);
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow')
            // The address of the private page is its key: no link on it may carry it elsewhere.
            ->header('Referrer-Policy', 'no-referrer');
    }

    /** @return array{0: string, 1: string} the type and the edition, while people without an account may post it */
    private function resolve(Request $request): array
    {
        $type = $request->route('type');
        $locale = $this->pages->locale($request);
        abort_unless(is_string($type) && $this->settings->guestsMay($type), 404);

        return [$type, $locale];
    }

    /**
     * The listing behind the link; or where to go when it moved to an account.
     *
     * @param  list<string>|null  $states
     */
    private function listing(Request $request, ?array $states = null): Listing|RedirectResponse
    {
        $id = $request->route('listing');
        $hash = $request->route('hash');
        $listing = is_numeric($id) ? Listing::query()->find((int) $id) : null;
        abort_unless($listing instanceof Listing && is_string($hash) && $this->links->valid($listing, $hash), 404);
        app()->setLocale($listing->locale);

        // Claimed by an account: managed there, by whoever holds it now. With accounts off, the link is the only way left.
        if ($listing->reader_id !== null && $this->readers->enabled()) {
            return redirect()->to($this->pages->url('account', $listing->locale));
        }

        abort_unless($states === null || in_array($listing->status, $states, true), 409);

        return $listing;
    }
}
