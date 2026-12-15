<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\InvoiceDriver;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\SavedCard;
use App\Modules\Membership\Engine\Lifecycle;
use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Models\Group;
use App\Modules\Membership\Models\GroupMember;
use App\Modules\Membership\Models\Invoice;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Support\MembershipPages;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Data\DriverFamily;
use App\Support\Dates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * My account → Membership: the plan, the next payment, the card, the payments;
 * cancel in two clicks (it lasts to the end of what was paid) or resume.
 */
final readonly class AccountController
{
    public function __construct(private ReaderAccounts $readers, private ReaderPages $readerPages, private MembershipPages $pages, private Editions $editions, private Payments $payments) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->readers->current();

        if (! $reader instanceof ReaderView) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->to($this->readerPages->url('login', $locale));
        }

        $membership = self::latest($reader->id);

        return response()->view('membership.public.account', [
            'locale' => $locale,
            'pages' => $this->readerPages,
            'reader' => $reader,
            'section' => 'membership',
            'title' => __('membership.account.title'),
            'membership' => $membership,
            'card' => $membership?->card_id !== null ? array_find($this->payments->cards($reader->id), static fn (SavedCard $card): bool => $card->id === $membership->card_id) : null,
            'paid' => $this->payments->paidBy($reader->id),
            'donations' => Donation::query()->where('reader_id', $reader->id)->where('frequency', 'monthly')->where('status', 'active')->get(),
            'invoices' => Invoice::query()->where('reader_id', $reader->id)->where('status', 'issued')->latest('issued_on')->limit(24)->get(),
            'action' => $this->pages->url('account', $locale),
            'join' => $this->pages->url('plans', $locale),
            'groups' => $this->groups($reader->id),
        ])->header('Cache-Control', 'no-store');
    }

    public function cancel(Request $request, Lifecycle $lifecycle): RedirectResponse
    {
        $locale = $this->locale($request);
        $membership = $this->own();
        $lifecycle->cancel($membership);

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', $membership->refresh()->status === MembershipStatus::Cancelled ? __('membership.account.cancelled_now') : __('membership.account.cancelled', ['date' => Dates::long($membership->current_period_end, $locale)]));
    }

    public function resume(Request $request, Lifecycle $lifecycle): RedirectResponse
    {
        $locale = $this->locale($request);
        $lifecycle->resume($this->own());

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __('membership.account.resumed'));
    }

    /** A renewal that did not go through: the reader pays it now, and may keep the card for the next ones. */
    public function pay(Request $request, Lifecycle $lifecycle): Response|RedirectResponse
    {
        $locale = $this->locale($request);
        $membership = $this->own();
        abort_unless($membership->status === MembershipStatus::PastDue || $membership->status === MembershipStatus::Paused, 409);
        $reader = $this->readers->current();
        abort_unless($reader instanceof ReaderView, 403);
        $save = $request->boolean('auto_renew') && $this->payments->recurringAvailable();

        try {
            $start = $this->payments->start($lifecycle->order($membership, $reader, $save));
        } catch (RuntimeException) {
            return redirect()->to($this->pages->url('account', $locale))->withErrors(['membership' => __('membership.join.not_started')]);
        }

        return $start->redirectUrl !== null ? redirect()->away($start->redirectUrl) : response((string) $start->html)->header('Cache-Control', 'no-store');
    }

    /** Forgets the saved card: renewals then come as a payment link. */
    public function forgetCard(Request $request): RedirectResponse
    {
        $locale = $this->locale($request);
        $membership = $this->own();

        if ($membership->card_id !== null) {
            $this->payments->forgetCard($membership->reader_id, $membership->card_id);
        }

        $membership->update(['card_id' => null, 'auto_renew' => false]);
        $membership->record('card_forgotten');

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __('membership.account.card_forgotten'));
    }

    /** The reader's own invoice, as the PDF the invoicing service made (kept once fetched). */
    public function invoice(Request $request, Drivers $drivers): Response
    {
        $this->locale($request);
        $reader = $this->readers->current();
        abort_unless($reader instanceof ReaderView, 403);
        $id = $request->route('invoice');
        $invoice = Invoice::query()->whereKey(is_numeric($id) ? (int) $id : 0)->where('reader_id', $reader->id)->where('status', 'issued')->first();
        abort_unless($invoice instanceof Invoice, 404);

        if ($invoice->pdf_path === null || ! Storage::disk('private')->exists($invoice->pdf_path)) {
            $pdf = $drivers->make(DriverFamily::Invoice, $invoice->driver, InvoiceDriver::class)->pdf($invoice->reference());
            $invoice->update(['pdf_path' => 'invoices/'.$invoice->id.'.pdf']);
            Storage::disk('private')->put((string) $invoice->pdf_path, $pdf);
        }

        return response((string) Storage::disk('private')->get((string) $invoice->pdf_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="factura-'.preg_replace('/[^A-Za-z0-9-]/', '-', $invoice->label()).'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public static function latest(int $readerId): ?Membership
    {
        return Membership::query()->with('plan')->where('reader_id', $readerId)->where('status', '!=', MembershipStatus::Pending)->latest('started_at')->latest('id')->first();
    }

    /** @return list<string> the group plans the reader holds a seat on, running today */
    private function groups(int $readerId): array
    {
        $names = [];
        $ids = GroupMember::query()->where('reader_id', $readerId)->pluck('group_id')->all();

        foreach (Group::query()->whereIn('id', $ids)->get() as $group) {
            if ($group->isCurrent()) {
                $names[] = $group->name;
            }
        }

        return $names;
    }

    /** The signed-in reader's own membership; nobody else's. */
    private function own(): Membership
    {
        $reader = $this->readers->current();
        abort_unless($reader instanceof ReaderView, 403);
        $membership = self::latest($reader->id);
        abort_unless($membership instanceof Membership, 404);

        return $membership;
    }

    private function locale(Request $request): string
    {
        $edition = $request->route('edition');
        $locale = $this->editions->default();

        if (is_string($edition)) {
            abort_unless($this->editions->isEnabled($edition) && $edition !== $locale, 404);
            $locale = $edition;
        }

        app()->setLocale($locale);

        return $locale;
    }
}
