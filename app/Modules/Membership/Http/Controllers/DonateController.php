<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentView;
use App\Modules\Membership\Engine\Donations;
use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Settings\DonationSettings;
use App\Modules\Membership\Support\MembershipPages;
use App\Modules\Platform\Contracts\Editions;
use Brick\Money\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Giving: once, by anyone; monthly, with an account (or by anyone, when the
 * newsroom has reader accounts off). And the page of supporters who agreed to be named.
 */
final readonly class DonateController
{
    public function __construct(private DonationSettings $settings, private MembershipPages $pages, private Editions $editions, private ReaderAccounts $readers, private Payments $payments) {}

    public function show(Request $request): Response
    {
        $locale = $this->locale($request);

        return response()->view('membership.public.donate', [
            'locale' => $locale,
            'settings' => $this->settings,
            'currency' => config()->string('newsforge.currency'),
            'available' => $this->payments->available(),
            'monthly' => $this->monthlyAvailable(),
            'reader' => $this->readers->current(),
            'action' => $this->pages->url('donate', $locale),
            'supporters' => $this->settings->supporters_page ? $this->pages->url('supporters', $locale) : null,
            // Without accounts, a monthly donor gets a new link to their gift here (the account does it otherwise).
            'accounts' => $this->readers->enabled(),
        ]);
    }

    public function give(Request $request, Donations $donations, ReaderPages $readerPages): Response|RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->readers->current();

        $monthly = $request->string('frequency')->value() === 'monthly';

        // A monthly gift lives in an account (to see it and stop it): sign in first, then back here.
        // Without accounts on the site, it is managed from the link in its e-mails instead.
        if ($monthly && ! $reader instanceof ReaderView && $this->readers->enabled()) {
            return redirect()->to($readerPages->url('login', $locale).'?next='.rawurlencode((string) parse_url($this->pages->url('donate', $locale), PHP_URL_PATH)));
        }

        // "Another amount", when typed, wins over the suggested one.
        if ($request->filled('amount_other')) {
            $request->merge(['amount' => $request->input('amount_other')]);
        }

        $request->validate([
            'amount' => ['required', 'integer', 'min:'.max(1, $this->settings->minimum), 'max:100000'],
            'frequency' => ['required', Rule::in($this->monthlyAvailable() ? ['once', 'monthly'] : ['once'])],
            'name' => [$reader instanceof ReaderView ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => [$reader instanceof ReaderView ? 'nullable' : 'required', 'email:rfc', 'max:190'],
            'public_name' => ['nullable', 'string', 'max:120'],
        ], [], ['amount' => mb_strtolower((string) __('membership.donate.amount')), 'name' => mb_strtolower((string) __('audience.fields.name')), 'email' => mb_strtolower((string) __('audience.fields.email'))]);

        $public = $request->boolean('is_public') ? ($request->filled('public_name') ? $request->string('public_name')->trim()->value() : ($reader->name ?? $request->string('name')->trim()->value())) : null;
        $donation = $donations->create(
            Money::of($request->integer('amount'), config()->string('newsforge.currency')),
            $monthly ? 'monthly' : 'once',
            $reader->name ?? $request->string('name')->trim()->value(),
            $reader->email ?? $request->string('email')->trim()->lower()->value(),
            $reader?->id,
            $locale,
            $public,
        );

        $prompt = $request->session()->get(PromptController::SESSION);

        if (is_int($prompt)) {
            $donation->update(['prompt_id' => $prompt]);
        }

        try {
            $start = $this->payments->start($donations->order($donation));
        } catch (RuntimeException) {
            return back()->withErrors(['amount' => __('membership.join.not_started')])->withInput();
        }

        return $start->redirectUrl !== null ? redirect()->away($start->redirectUrl) : response((string) $start->html)->header('Cache-Control', 'no-store');
    }

    public function thanks(Request $request): Response
    {
        $locale = $this->locale($request);
        $payment = $request->filled('payment') ? $this->payments->find($request->string('payment')->value()) : null;

        return response()->view('membership.public.donated', [
            'locale' => $locale,
            'payment' => $payment instanceof PaymentView ? $payment : null,
            'again' => $this->pages->url('donate', $locale),
        ])->header('Cache-Control', 'no-store');
    }

    /** Names only, of donors who said yes: never amounts, never anyone else. */
    public function supporters(Request $request): Response
    {
        $locale = $this->locale($request);
        abort_unless($this->settings->enabled && $this->settings->supporters_page, 404);

        return response()->view('membership.public.supporters', [
            'locale' => $locale,
            'names' => Donation::query()->where('is_public', true)->whereIn('status', ['paid', 'active'])->whereNotNull('public_name')
                ->orderBy('public_name')->distinct()->pluck('public_name')->all(),
            'canonical' => $this->pages->url('supporters', $locale),
            'donate' => $this->pages->url('donate', $locale),
        ]);
    }

    /** The donor stops their monthly gift (My account → Membership). */
    public function cancel(Request $request, Donations $donations): RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->readers->current();
        abort_unless($reader instanceof ReaderView, 403);
        $id = $request->route('donation');
        $donation = Donation::query()->whereKey(is_numeric($id) ? (int) $id : 0)->where('reader_id', $reader->id)->where('status', 'active')->first();
        abort_unless($donation instanceof Donation, 404);
        $donations->cancel($donation);

        return redirect()->to($this->pages->url('account', $locale))->with('reader_status', __('membership.donate.stopped'));
    }

    private function monthlyAvailable(): bool
    {
        return $this->settings->monthly && $this->payments->available() && $this->payments->recurringAvailable();
    }

    private function locale(Request $request): string
    {
        abort_unless($this->settings->enabled, 404);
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
