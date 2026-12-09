<?php

declare(strict_types=1);

namespace App\Modules\Listings\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Listings\Actions\Publication;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Settings\ListingSettings;
use App\Modules\Listings\Support\ListingForm;
use App\Modules\Listings\Support\ListingPages;
use App\Modules\Listings\Support\Photos;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Platform\Contracts\Newsroom;
use App\Support\MoneyFormat;
use Brick\Money\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * My account → Listings (PLAN › Readers: "my articles and media"): what the
 * reader sent and where it stands, sending a new one, editing (it goes back
 * to the moderator), paying once approved, renewing, taking it down.
 */
final readonly class AccountController
{
    /** States the author may still edit; an edit sends it back to the moderator. */
    private const array EDITABLE = ['pending', 'awaiting_payment', 'published', 'rejected'];

    public function __construct(private ListingPages $pages, private ReaderAccounts $readers, private ReaderPages $readerPages, private ListingSettings $settings) {}

    public function index(Request $request, Publication $publication): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $listings = Listing::query()->where('reader_id', $reader->id)->with(['decisions', 'media'])->latest('id')->limit(200)->get();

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
            'editable' => self::EDITABLE,
        ])->header('Cache-Control', 'no-store');
    }

    public function create(Request $request): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $type = $this->type($request);
        $reader = $this->reader($request, $locale);

        return $reader instanceof RedirectResponse ? $reader : $this->form($locale, $reader, new Listing(['type' => $type, 'locale' => $locale, 'contact_name' => $reader->name, 'contact_email' => $reader->email, 'country' => 'RO']));
    }

    public function store(Request $request, Photos $photos): RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $type = $this->type($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        abort_unless($reader->verified, 403);
        $this->validate($request, $type, 0);
        $featured = $request->boolean('featured') && $this->settings->featuredFee($type)->isPositive();
        $fee = $this->settings->fee($type)->plus($featured ? $this->settings->featuredFee($type) : Money::zero(config()->string('newsforge.currency')));

        $listing = DB::transaction(function () use ($request, $type, $locale, $reader, $featured, $fee, $photos): Listing {
            $listing = Listing::query()->create([
                ...ListingForm::values($request, $type),
                'type' => $type,
                'status' => 'pending',
                'locale' => $locale,
                'reader_id' => $reader->id,
                'fee' => $fee->getMinorAmount()->toInt(),
                'featured_days' => $featured ? $this->settings->featured_days : 0,
                'billing' => $this->billing($request),
                'submitted_at' => now(),
            ]);
            $photos->add($listing, (array) $request->file('photos', []));

            return $listing;
        });

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __($listing->fee > 0 ? 'listings.account.sent_paid' : 'listings.account.sent', ['amount' => MoneyFormat::format($listing->due(), $locale)]));
    }

    public function edit(Request $request): Response|RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        return $reader instanceof RedirectResponse ? $reader : $this->form($locale, $reader, $this->own($request, $reader, self::EDITABLE));
    }

    public function update(Request $request, Photos $photos): RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $listing = $this->own($request, $reader, self::EDITABLE);
        $kept = $listing->getMedia(Listing::PHOTOS)->reject(static fn (Media $m): bool => in_array((string) $m->id, array_map(static fn (mixed $id): string => is_scalar($id) ? (string) $id : '', (array) $request->input('remove_photos', [])), true))->count();
        $this->validate($request, $listing->type, $kept);

        DB::transaction(static function () use ($request, $listing, $photos): void {
            $listing->update([...ListingForm::values($request, $listing->type), 'status' => 'pending', 'submitted_at' => now()]);
            $photos->remove($listing, (array) $request->input('remove_photos', []));
            $photos->add($listing, (array) $request->file('photos', []));
        });

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __('listings.account.edited'));
    }

    public function pay(Request $request, Payments $payments, Newsroom $newsroom): RedirectResponse|Response
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $listing = $this->own($request, $reader, ['awaiting_payment']);

        try {
            $start = $payments->start(new PaymentOrder(
                payableType: Listing::PAYABLE,
                payableId: $listing->id,
                amount: $listing->due(),
                description: (string) __('listings.payment.description', ['number' => 'L-'.$listing->id, 'site' => $newsroom->identity()->name], $locale),
                email: $reader->email,
                name: $reader->name,
                locale: $locale,
                returnTo: $this->pages->url('account', $locale),
                readerId: $reader->id,
            ));
        } catch (RuntimeException) {
            return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __('listings.payment.not_started'));
        }

        return $start->redirectUrl !== null ? redirect()->away($start->redirectUrl) : response((string) $start->html)->header('Cache-Control', 'no-store');
    }

    public function renew(Request $request, Publication $publication): RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $listing = $this->own($request, $reader, ['published', 'expired']);
        abort_unless($publication->renewable($listing), 409);
        $publication->renew($listing);

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __($listing->status === 'awaiting_payment' ? 'listings.account.renew_pay' : 'listings.account.renewed'));
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $locale = $this->pages->locale($request);
        $reader = $this->reader($request, $locale);

        if ($reader instanceof RedirectResponse) {
            return $reader;
        }

        $this->own($request, $reader, ['pending', 'awaiting_payment', 'published'])->update(['status' => 'withdrawn', 'featured_until' => null]);

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __('listings.account.withdrawn'));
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
            'maxPhotos' => $this->maxPhotos($type),
            'fee' => $this->settings->fee($type),
            'featuredFee' => $this->settings->featuredFee($type),
            'featuredDays' => $this->settings->featured_days,
            'duration' => $this->settings->duration($type),
            'action' => $listing->exists ? $this->pages->url('account', $locale, (string) $listing->id) : $this->pages->url('account', $locale, 'new/'.$type),
            'back' => $this->pages->url('account', $locale),
        ])->header('Cache-Control', 'no-store');
    }

    private function validate(Request $request, string $type, int $kept): void
    {
        $max = $this->maxPhotos($type);
        $request->validate([
            ...ListingForm::rules($type),
            'photos' => ['nullable', 'array', 'max:'.max(0, $max - $kept)],
            'photos.*' => ['image', 'mimes:jpeg,png,webp', 'max:8192', 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'],
            'remove_photos' => ['nullable', 'array'],
            'featured' => ['boolean'],
            'billing' => ['nullable', 'array'],
            'billing.*' => ['nullable', 'string', 'max:200'],
            'billing.tax_id' => ['nullable', 'required_with:billing.company', 'string', 'max:20'],
            'billing.company' => ['nullable', 'required_with:billing.tax_id', 'string', 'max:200'],
            'rules' => ['accepted'],
        ], [], [...ListingForm::attributes(), 'photos' => mb_strtolower((string) __('listings.fields.photos')), 'rules' => mb_strtolower((string) __('listings.form.rules_short'))]);

        if ($request->filled('website')) {
            throw ValidationException::withMessages(['title' => __('listings.form.refused')]);
        }
    }

    /** @return array<string, string>|null */
    private function billing(Request $request): ?array
    {
        $billing = array_filter(array_map(static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null, array_intersect_key((array) $request->input('billing', []), array_flip(['company', 'tax_id', 'registration', 'street', 'locality', 'county']))));

        return isset($billing['company']) ? $billing : null;
    }

    private function maxPhotos(string $type): int
    {
        return $type === 'classified' ? max(1, $this->settings->max_photos) : 1;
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
