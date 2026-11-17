<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentView;
use App\Modules\Membership\Engine\Lifecycle;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Support\MembershipPages;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Becoming a member: the plans, the payment, the thank-you page. Honest and
 * calm (mockups/PublicPaywall): no countdowns, the price per period said
 * plainly, cancelling as easy as joining.
 */
final readonly class JoinController
{
    public function __construct(private Editions $editions, private MembershipPages $pages, private ReaderAccounts $readers) {}

    public function plans(Request $request, Memberships $memberships, Payments $payments, Pages $content): Response
    {
        $locale = $this->locale($request);
        $currency = $this->currency($request);
        $reader = $this->readers->current();

        return response()->view('membership.public.plans', [
            'locale' => $locale,
            'currency' => $currency,
            'plans' => self::onSale($currency),
            'member' => $reader instanceof ReaderView ? $memberships->activeFor($reader->id) : null,
            'reader' => $reader,
            'available' => $payments->available(),
            'recurring' => $payments->available() && $payments->recurringAvailable(),
            'action' => $this->pages->url('plans', $locale),
            'account' => $this->pages->url('account', $locale),
            'terms' => $content->trustLinks($locale)['terms']['url'] ?? null,
        ]);
    }

    public function join(Request $request, Lifecycle $lifecycle, Payments $payments, ReaderPages $readerPages): Response|RedirectResponse
    {
        $locale = $this->locale($request);
        $currency = $this->currency($request);
        $reader = $this->readers->current();

        // Membership needs an account: sign in (or make one), then back here.
        if (! $reader instanceof ReaderView) {
            return redirect()->to($readerPages->url('login', $locale).'?next='.rawurlencode((string) parse_url($this->pages->url('plans', $locale), PHP_URL_PATH)));
        }

        $request->validate([
            'plan' => ['required', 'integer', 'in:'.implode(',', self::onSale($currency)->modelKeys() ?: [0])],
            'terms' => ['accepted'],
            'billing' => ['array'],
            'billing.*' => ['nullable', 'string', 'max:200'],
            'billing.tax_id' => ['nullable', 'required_with:billing.company', 'string', 'max:20'],
            'billing.company' => ['nullable', 'required_with:billing.tax_id', 'string', 'max:200'],
        ], [], ['plan' => mb_strtolower((string) __('membership.join.plan')), 'terms' => mb_strtolower((string) __('membership.join.terms_short')), 'billing.company' => mb_strtolower((string) __('membership.join.billing.company')), 'billing.tax_id' => mb_strtolower((string) __('membership.join.billing.tax_id'))]);

        $plan = Plan::query()->findOrFail($request->integer('plan'));
        $autoRenew = $request->boolean('auto_renew') && $payments->recurringAvailable();
        $membership = $lifecycle->start($plan, $reader->id, $currency, $locale, $autoRenew);
        $billing = array_filter(array_map(static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null, array_intersect_key((array) $request->input('billing', []), array_flip(['company', 'tax_id', 'registration', 'street', 'locality', 'county']))));

        if (isset($billing['company'])) {
            $membership->update(['billing' => $billing]);
        }

        // Followed here from a prompt: counted as its conversion once paid.
        $prompt = $request->session()->get(PromptController::SESSION);

        if (is_int($prompt)) {
            $membership->update(['prompt_id' => $prompt]);
        }

        try {
            $start = $payments->start($lifecycle->order($membership, $reader, $autoRenew));
        } catch (RuntimeException) {
            return back()->withErrors(['plan' => __('membership.join.not_started')])->withInput();
        }

        // A hosted form (some banks) is a page that posts itself; the others are a redirect.
        return $start->redirectUrl !== null ? redirect()->away($start->redirectUrl) : response((string) $start->html)->header('Cache-Control', 'no-store');
    }

    public function thanks(Request $request, Payments $payments): Response
    {
        $locale = $this->locale($request);
        $payment = $request->filled('payment') ? $payments->find($request->string('payment')->value()) : null;

        return response()->view('membership.public.thanks', [
            'locale' => $locale,
            'payment' => $payment instanceof PaymentView ? $payment : null,
            'plans' => $this->pages->url('plans', $locale),
            'account' => $this->pages->url('account', $locale),
        ])->header('Cache-Control', 'no-store');
    }

    /** @return Collection<int, Plan> the plans sold in a currency, in order */
    public static function onSale(string $currency): Collection
    {
        return Plan::query()->where('is_active', true)->whereNotNull('prices->'.$currency)->orderBy('position')->orderBy('id')->get();
    }

    /** The currency prices are shown in: the reader's choice among those sold, else the newsroom's. */
    private function currency(Request $request): string
    {
        $default = config()->string('newsforge.currency');
        $wanted = strtoupper($request->string('currency')->value());

        return $wanted !== '' && preg_match('/^[A-Z]{3}$/', $wanted) === 1 && self::onSale($wanted)->isNotEmpty() ? $wanted : $default;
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
