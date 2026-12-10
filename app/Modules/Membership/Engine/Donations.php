<?php

declare(strict_types=1);

namespace App\Modules\Membership\Engine;

use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\Membership\Data\PaymentView;
use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Models\PaymentCard;
use App\Modules\Membership\Notifications\MembershipMail;
use App\Modules\Membership\Support\MembershipPages;
use App\Support\MoneyFormat;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * A donation's life: a one-off gift is paid once; a monthly one is charged on
 * the card the donor agreed to keep, every month, until they stop it or the
 * card is refused (then it stops, and the donor is told how to start again).
 * Every monthly gift has its own page, from the link in its e-mails, where
 * the donor stops it: the only way for a donor without an account.
 */
final readonly class Donations
{
    public function __construct(private Payments $payments, private MembershipPages $pages) {}

    public function create(Money $amount, string $frequency, string $name, string $email, ?int $readerId, string $locale, ?string $publicName): Donation
    {
        $donation = Donation::query()->create([
            'reader_id' => $readerId,
            'name' => $name,
            'email' => $email,
            'amount' => $amount->getMinorAmount()->toInt(),
            'currency' => $amount->getCurrency()->getCurrencyCode(),
            'frequency' => $frequency,
            'status' => 'pending',
            'is_public' => $publicName !== null,
            'public_name' => $publicName,
            'locale' => $locale,
        ]);
        $donation->update(['number' => sprintf('D-%06d', $donation->id)]);

        return $donation;
    }

    public function order(Donation $donation): PaymentOrder
    {
        return new PaymentOrder(
            payableType: Donation::PAYABLE,
            payableId: $donation->id,
            amount: $donation->money(),
            description: (string) __('membership.donate.description', ['number' => (string) $donation->number], $donation->locale),
            email: $donation->email,
            name: $donation->name,
            locale: $donation->locale,
            returnTo: $this->pages->url('donated', $donation->locale),
            readerId: $donation->reader_id,
            saveCard: $donation->isMonthly(),
        );
    }

    /** A donation payment came in: the gift is paid, or the monthly one starts or carries on. */
    public function paid(PaymentSettled $payment): void
    {
        if ($payment->payableType !== Donation::PAYABLE) {
            return;
        }

        $card = $this->payments->cardSavedBy($payment->paymentId);
        $first = DB::transaction(static function () use ($payment, $card): ?Donation {
            $donation = Donation::query()->whereKey($payment->payableId)->lockForUpdate()->first();

            // Only a donation waiting for its first payment, or a monthly one still running, moves;
            // a stopped one never comes back to life, and each payment counts once.
            if (! $donation instanceof Donation || ! in_array($donation->status, ['pending', 'active'], true) || $donation->last_payment_id === $payment->paymentId) {
                return null;
            }

            $wasPending = $donation->status === 'pending';
            $now = CarbonImmutable::now();
            $donation->update($donation->isMonthly()
                ? ['status' => 'active', 'last_paid_at' => $now, 'last_payment_id' => $payment->paymentId, 'next_charge_at' => ($donation->next_charge_at ?? $now)->addMonthNoOverflow(), 'card_id' => $card->id ?? $donation->card_id]
                : ['status' => 'paid', 'last_paid_at' => $now, 'last_payment_id' => $payment->paymentId]);

            return $wasPending ? $donation : null;
        });

        if ($first instanceof Donation) {
            $this->tell($first, $first->isMonthly() ? 'donated_monthly' : 'donated');
        }
    }

    /** A monthly gift whose month is over: charged on the saved card, or stopped. */
    public function renew(Donation $donation): void
    {
        $payment = $donation->card_id !== null ? $this->payments->chargeCard($this->order($donation), $donation->card_id) : null;

        if ($payment instanceof PaymentView && $payment->outcome === PaymentOutcome::Paid) {
            return; // PaymentSettled has carried it on.
        }

        // Still in progress at the processor (an extra check by the bank): looked at again tomorrow, not stopped.
        if ($payment instanceof PaymentView && $payment->outcome->isOpen()) {
            $donation->update(['next_charge_at' => now()->addDay()]);

            return;
        }

        $this->stop($donation);
        $this->tell($donation, 'donation_stopped');
    }

    public function cancel(Donation $donation): void
    {
        $this->stop($donation);
    }

    /** The address of the gift's own page: the e-mail link proves the donor, nothing else is asked. */
    public function manageUrl(Donation $donation): string
    {
        return route('membership.donation.manage', ['donation' => $donation->id, 'hash' => $this->hash($donation)]);
    }

    public function isManageHash(Donation $donation, string $hash): bool
    {
        return hash_equals($this->hash($donation), $hash);
    }

    /** A new link to each monthly gift running from this address (a lost e-mail); nothing tells whether there is one. */
    public function sendLinks(string $email): void
    {
        $running = Donation::query()->where('email', mb_strtolower(trim($email)))->where('frequency', 'monthly')->where('status', 'active')->get();

        foreach ($running as $donation) {
            $this->tell($donation, 'donation_link');
        }
    }

    private function stop(Donation $donation): void
    {
        $donation->update(['status' => 'cancelled', 'cancelled_at' => now(), 'next_charge_at' => null]);

        // A card kept for a donor without an account has no other use: it goes with the gift.
        if ($donation->reader_id === null && $donation->card_id !== null) {
            PaymentCard::query()->whereKey($donation->card_id)->whereNull('reader_id')->delete();
        }
    }

    private function hash(Donation $donation): string
    {
        return hash_hmac('sha256', 'donation|'.$donation->id.'|'.$donation->email, config()->string('app.key'));
    }

    /** @param 'donated'|'donated_monthly'|'donation_link'|'donation_stopped' $kind */
    private function tell(Donation $donation, string $kind): void
    {
        // A running monthly gift points at its own page (to stop it); the others at the donation page.
        $url = in_array($kind, ['donated_monthly', 'donation_link'], true) ? $this->manageUrl($donation) : $this->pages->url('donate', $donation->locale);

        Notification::route('mail', $donation->email)->notify(new MembershipMail($kind, $url, $donation->locale, [
            'name' => $donation->name,
            'amount' => MoneyFormat::format($donation->money(), $donation->locale),
            'number' => (string) $donation->number,
        ]));
    }
}
