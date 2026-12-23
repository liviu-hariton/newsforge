<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Actions\PayOrder;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Actions\RenewListing;
use App\Modules\Listings\Actions\ReviseListing;
use App\Modules\Listings\Actions\SubmitListing;
use App\Modules\Listings\Actions\WithdrawListing;
use App\Modules\Listings\Http\ListingInput;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingOrder;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\ListingForm;
use App\Modules\Listings\Support\ListingPages;
use App\Modules\Listings\Support\Photos;
use App\Modules\Listings\Support\Plans;
use App\Support\MoneyFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * My account → Listings (PLAN › Readers: "my articles and media"): what the
 * reader sent and where it stands, sending a new one on a plan they choose,
 * editing (it goes back to the moderator), paying once approved, renewing,
 * taking it down.
 */
final readonly class AccountController
{
    public function __construct(private ListingPages $pages, private ReaderAccounts $readers, private ReaderPages $readerPages, private ListingSettings $settings, private Plans $plans) {}

    public function index(Request $request, Publication $publication): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        // Sent earlier from the same address, before there was an account or without signing in: theirs, once both are confirmed.
        if ($reader->verified) {
            Listing::query()->whereNull('reader_id')->where('author_email', mb_strtolower($reader->email))->whereNotNull('confirmed_at')->update(['reader_id' => $reader->id]);
        }

        $listings = Listing::query()->where('reader_id', $reader->id)->with(['decisions', 'orders', 'media'])->latest('id')->limit(200)->get();

        return response()->view('listings.public.account', [
            'locale' => $locale,
            'pages' => $this->readerPages,
            'listingPages' => $this->pages,
            'reader' => $reader,
            'section' => 'listings',
            'title' => __('listings.account.title'),
            'listings' => $listings,
            'renewable' => $listings->filter($publication->renewable(...))->modelKeys(),
            'types' => array_values(array_filter(Listing::TYPES, $this->settings->readersMay(...))),
        ])->header('Cache-Control', 'no-store');
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $type = $this->type($request);
        $reader = $this->reader($request, $locale);

        return $reader instanceof RedirectResponse ? $reader : $this->form($locale, $reader, new Listing(['type' => $type, 'locale' => $locale, 'contact_name' => $reader->name, 'contact_email' => $reader->email, 'country' => 'RO']));
    }

    public function store(Request $request, SubmitListing $submit): RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $type = $this->type($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        abort_unless($reader->verified, 403);
        $author = $this->plans->author($reader);
        $offer = ListingInput::offer($request, $this->plans->offers($type, $author, $locale));
        ListingInput::listing($request, $type, $offer->terms->photos);
        $listing = $submit->handle($type, $locale, $author, $offer, ListingForm::values($request, $type), (array) $request->file('photos', []), $offer->isPaid() ? ListingInput::billing($request) : null);

        return $this->back($locale, match ($listing->status) {
            'published' => 'listings.account.published_now',
            'awaiting_payment' => 'listings.account.pay_now',
            default => $offer->isPaid() ? 'listings.account.sent_paid' : 'listings.account.sent',
        }, ['amount' => MoneyFormat::format($offer->price, $locale)]);
    }

    public function edit(Request $request): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        return $reader instanceof RedirectResponse ? $reader : $this->form($locale, $reader, $this->own($request, $reader, ReviseListing::EDITABLE));
    }

    public function update(Request $request, ReviseListing $revise): RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $listing = $this->own($request, $reader, ReviseListing::EDITABLE);
        ListingInput::listing($request, $listing->type, ($listing->photo_limit ?? $this->settings->photos($listing->type)) - ListingInput::kept($request, $listing));
        $revise->handle($listing, ListingForm::values($request, $listing->type), (array) $request->file('photos', []), (array) $request->input('remove_photos', []));

        return $this->back($locale, match ($listing->status) {
            'published' => 'listings.account.edited_live',
            'awaiting_payment' => 'listings.account.pay_now',
            default => 'listings.account.edited',
        });
    }

    public function pay(Request $request, PayOrder $pay): RedirectResponse|Response
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $order = $this->own($request, $reader, ['awaiting_payment', 'published', 'expired'])->toPay();
        abort_unless($order instanceof ListingOrder, 409);

        return $this->start($pay, $order, $reader, $locale);
    }

    public function renewal(Request $request, Publication $publication): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $listing = $this->own($request, $reader, ['published', 'expired']);
        abort_unless($publication->renewable($listing), 409);

        return response()->view('listings.public.renew', [
            'locale' => $locale,
            'pages' => $this->readerPages,
            'reader' => $reader,
            'section' => 'listings',
            'title' => __('listings.renew.title'),
            'listing' => $listing,
            'type' => $listing->type,
            'offers' => $this->plans->offers($listing->type, $this->plans->author($reader), $locale, $listing),
            'action' => $this->pages->url('account', $locale, $listing->id.'/renew'),
            'back' => $this->pages->url('account', $locale),
        ])->header('Cache-Control', 'no-store');
    }

    public function renew(Request $request, Publication $publication, RenewListing $renew, PayOrder $pay): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $listing = $this->own($request, $reader, ['published', 'expired']);
        abort_unless($publication->renewable($listing), 409);
        $offer = ListingInput::offer($request, $this->plans->offers($listing->type, $this->plans->author($reader), $locale, $listing));
        $order = $renew->handle($listing, $offer, $offer->isPaid() ? ListingInput::billing($request) : null);

        return $order instanceof ListingOrder ? $this->start($pay, $order, $reader, $locale) : $this->back($locale, 'listings.account.renewed');
    }

    public function withdraw(Request $request, WithdrawListing $withdraw): RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $withdraw->handle($this->own($request, $reader, WithdrawListing::WITHDRAWABLE));

        return $this->back($locale, 'listings.account.withdrawn');
    }

    private function start(PayOrder $pay, ListingOrder $order, ReaderView $reader, string $locale): RedirectResponse|Response
    {
        try {
            $start = $pay->handle($order, $this->plans->author($reader), $locale, $this->pages->url('account', $locale));
        } catch (RuntimeException) {
            return $this->back($locale, 'listings.payment.not_started');
        }

        return $start->redirectUrl !== null ? redirect()->away($start->redirectUrl) : response((string) $start->html)->header('Cache-Control', 'no-store');
    }

    /** @param array<string, string> $replace */
    private function back(string $locale, string $message, array $replace = []): RedirectResponse
    {
        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __($message, $replace));
    }

    private function form(string $locale, ReaderView $reader, Listing $listing): Response
    {
        $type = $listing->type;

        return response()->view('listings.public.form', [
            'locale' => $locale,
            'pages' => $this->readerPages,
            'reader' => $reader,
            'section' => 'listings',
            'title' => __($listing->exists ? 'listings.account.edit_title' : 'listings.account.new_titles.'.$type),
            'listing' => $listing,
            'type' => $type,
            'categories' => ListingForm::categories($type, $locale),
            'photos' => $listing->exists ? Photos::of($listing) : [],
            'photoLimit' => $listing->photo_limit ?? $this->settings->photos($type),
            'offers' => $listing->exists ? [] : $this->plans->offers($type, $this->plans->author($reader), $locale),
            'action' => $listing->exists ? $this->pages->url('account', $locale, (string) $listing->id) : $this->pages->url('account', $locale, 'new/'.$type),
            'back' => $this->pages->url('account', $locale),
        ])->header('Cache-Control', 'no-store');
    }

    private function type(Request $request): string
    {
        $type = $request->route('type');
        abort_unless(is_string($type) && $this->settings->readersMay($type), 404);

        return $type;
    }

    /** @param list<string> $states */
    private function own(Request $request, ReaderView $reader, array $states): Listing
    {
        $id = $request->route('listing');
        $listing = Listing::query()->whereKey(is_numeric($id) ? (int) $id : 0)->where('reader_id', $reader->id)->first();
        abort_unless($listing instanceof Listing, 404);
        abort_unless(in_array($listing->status, $states, true), 409);

        return $listing;
    }

    private function reader(Request $request, string $locale): ReaderView|RedirectResponse
    {
        $reader = $this->readers->current();

        if ($reader instanceof ReaderView) {
            return $reader;
        }

        $request->session()->put('url.intended', $request->isMethod('GET') ? $request->fullUrl() : $this->pages->url('account', $locale));

        return redirect()->to($this->readerPages->url('login', $locale));
    }
}
