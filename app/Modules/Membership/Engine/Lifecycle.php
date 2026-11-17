<?php

declare(strict_types=1);

namespace App\Modules\Membership\Engine;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\MembershipEnded;
use App\Modules\Membership\Data\MembershipRenewed;
use App\Modules\Membership\Data\MembershipStarted;
use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentSettled;
use App\Modules\Membership\Data\SavedCard;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\Plan;
use App\Modules\Membership\Notifications\MembershipMail;
use App\Modules\Membership\Settings\MembershipSettings;
use App\Modules\Membership\Support\MembershipPages;
use App\Support\MoneyFormat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;

/**
 * A membership's life (after SyncSHOP's subscription engine, paid by
 * payments instead of orders): it starts when its first payment comes in;
 * each renewal charges the saved card (with the reader's yes) or asks the
 * reader to pay from a link; an unpaid renewal is retried on the dunning
 * schedule, then the membership is cancelled or paused. The price and period
 * are the member's own: a plan change never reaches them unannounced.
 */
final readonly class Lifecycle
{
    public const string PAYABLE = 'membership';

    public function __construct(
        private Payments $payments,
        private MembershipSettings $settings,
        private ReaderAccounts $readers,
        private MembershipPages $pages,
    ) {}

    /** A membership waiting for its first payment. A reader's earlier attempt that never got paid is replaced. */
    public function start(Plan $plan, int $readerId, string $currency, string $locale, bool $autoRenew): Membership
    {
        $price = $plan->price($currency) ?? throw new InvalidArgumentException('The plan has no price in '.$currency.'.');
        Membership::query()->where('reader_id', $readerId)->where('status', MembershipStatus::Pending)->delete();

        $membership = Membership::query()->create([
            'plan_id' => $plan->id,
            'reader_id' => $readerId,
            'status' => MembershipStatus::Pending,
            'currency' => $currency,
            'amount' => $price->getMinorAmount()->toInt(),
            'interval' => $plan->interval,
            'interval_count' => $plan->interval_count,
            'locale' => $locale,
            'auto_renew' => $autoRenew,
        ]);
        $membership->update(['number' => sprintf('M-%06d', $membership->id)]);

        return $membership;
    }

    /** The payment order for a membership's next payment (the first one, or a renewal). */
    public function order(Membership $membership, ReaderView $reader, bool $saveCard): PaymentOrder
    {
        $plan = $membership->plan;

        return new PaymentOrder(
            payableType: self::PAYABLE,
            payableId: $membership->id,
            amount: $membership->money(),
            description: (string) __('membership.payment_description', ['plan' => $plan->nameIn($membership->locale), 'number' => (string) $membership->number], $membership->locale),
            email: $reader->email,
            name: $reader->name,
            locale: $membership->locale,
            returnTo: $this->pages->url('thanks', $membership->locale),
            readerId: $reader->id,
            saveCard: $saveCard,
        );
    }

    /** A membership payment came in: the first one starts it, a later one renews it. Once per payment. */
    public function paid(PaymentSettled $payment): void
    {
        if ($payment->payableType !== self::PAYABLE) {
            return;
        }

        $card = $this->payments->cardSavedBy($payment->paymentId);
        $event = DB::transaction(static function () use ($payment, $card): ?object {
            $membership = Membership::query()->whereKey($payment->payableId)->lockForUpdate()->first();

            if (! $membership instanceof Membership || $membership->events()->where('payment_id', $payment->paymentId)->exists()) {
                return null;
            }

            $now = CarbonImmutable::now();

            if ($membership->status === MembershipStatus::Pending) {
                // Starting a membership ends any other the reader still had (a plan change).
                Membership::query()->where('reader_id', $membership->reader_id)->whereKeyNot($membership->id)
                    ->whereIn('status', [MembershipStatus::Active, MembershipStatus::PastDue])
                    ->update(['status' => MembershipStatus::Cancelled, 'cancelled_at' => $now, 'next_attempt_at' => null]);
                $membership->update([
                    'status' => MembershipStatus::Active,
                    'started_at' => $now,
                    'current_period_end' => $membership->interval->after($now, $membership->interval_count),
                    'card_id' => $card?->id,
                    'auto_renew' => $membership->auto_renew && $card instanceof SavedCard,
                ]);
                $membership->record('started', $payment->paymentId);

                return new MembershipStarted($membership->id, $membership->reader_id, $payment->paymentId);
            }

            $from = $membership->current_period_end instanceof CarbonImmutable && $membership->current_period_end->isFuture() ? $membership->current_period_end : $now;
            $membership->update([
                'status' => MembershipStatus::Active,
                'current_period_end' => $membership->interval->after($from, $membership->interval_count),
                'failed_attempts' => 0,
                'next_attempt_at' => null,
                'last_failure' => null,
                'paused_at' => null,
                // Paid from the link on a new card, with the reader's yes: that card pays the next ones.
                'card_id' => $card->id ?? $membership->card_id,
                'auto_renew' => $card instanceof SavedCard ? true : $membership->auto_renew,
            ]);
            $membership->record('renewed', $payment->paymentId);

            return new MembershipRenewed($membership->id, $membership->reader_id, $payment->paymentId);
        });

        if ($event !== null) {
            event($event);
        }
    }

    /** A membership whose period is over: renewed, or ended when the reader cancelled it to the end. */
    public function renew(Membership $membership): void
    {
        if ($membership->cancel_at_period_end) {
            $this->finish($membership, 'ended');

            return;
        }

        $reader = $this->readers->find($membership->reader_id);

        if (! $reader instanceof ReaderView) {
            $this->finish($membership, 'ended', 'no_reader');

            return;
        }

        if ($membership->auto_renew && $membership->card_id !== null) {
            $payment = $this->payments->chargeCard($this->order($membership, $reader, false), $membership->card_id);

            if ($payment->outcome === PaymentOutcome::Paid) {
                return; // PaymentSettled has renewed it.
            }

            $this->fail($membership->refresh(), $reader, $payment->reasonMessage ?? (string) __('membership.failures.declined', [], $membership->locale));

            return;
        }

        // No saved card: the reader pays from a link; reminded on the same schedule.
        $this->fail($membership, $reader, (string) __('membership.failures.awaiting', [], $membership->locale));
    }

    /** The reader stops it: it lasts to the end of the period they paid for. */
    public function cancel(Membership $membership): void
    {
        if ($membership->status === MembershipStatus::PastDue) {
            $this->finish($membership, 'cancelled');

            return;
        }

        $membership->update(['cancel_at_period_end' => true]);
        $membership->record('cancel_requested');
    }

    public function resume(Membership $membership): void
    {
        $membership->update(['cancel_at_period_end' => false]);
        $membership->record('resumed');
    }

    /** Stops it now (the newsroom, or after the last retry). */
    public function finish(Membership $membership, string $type, ?string $note = null, ?int $userId = null): void
    {
        $membership->update(['status' => MembershipStatus::Cancelled, 'cancelled_at' => now(), 'cancel_at_period_end' => false, 'next_attempt_at' => null]);
        $membership->record($type, null, $note, $userId);
        event(new MembershipEnded($membership->id, $membership->reader_id));
    }

    private function fail(Membership $membership, ReaderView $reader, string $reason): void
    {
        $retries = $this->settings->retries();
        $attempt = $membership->failed_attempts + 1;

        if ($attempt > count($retries)) {
            $this->end($membership, $reason);

            return;
        }

        $membership->update([
            'status' => MembershipStatus::PastDue,
            'failed_attempts' => $attempt,
            'next_attempt_at' => now()->addDays($retries[$attempt - 1]),
            'last_failure' => mb_substr($reason, 0, 500),
        ]);
        $membership->record('payment_failed', null, $reason);
        Notification::route('mail', $reader->email)->notify(new MembershipMail('renewal_failed', $this->pages->url('account', $membership->locale), $membership->locale, ['plan' => $membership->plan->nameIn($membership->locale), 'amount' => MoneyFormat::format($membership->money(), $membership->locale)]));
    }

    /** After the last retry: cancelled, or paused when the newsroom chose so. */
    private function end(Membership $membership, string $reason): void
    {
        if ($this->settings->after_failures === 'pause') {
            $membership->update(['status' => MembershipStatus::Paused, 'paused_at' => now(), 'next_attempt_at' => null, 'last_failure' => mb_substr($reason, 0, 500)]);
            $membership->record('paused_unpaid', null, $reason);
            event(new MembershipEnded($membership->id, $membership->reader_id));

            return;
        }

        $membership->update(['last_failure' => mb_substr($reason, 0, 500)]);
        $this->finish($membership, 'ended_unpaid', $reason);
    }
}
