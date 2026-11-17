<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\PaymentOrder;
use App\Modules\Membership\Data\PaymentStart;
use App\Modules\Membership\Data\PaymentView;
use App\Modules\Membership\Data\SavedCard;
use RuntimeException;

/**
 * Card payments through the newsroom's processor (PLAN › Reader revenue).
 * A payment that comes in fires PaymentSettled, once, for the module that
 * asked for it.
 */
interface Payments
{
    /** Whether a processor is switched on (else nothing can be paid by card). */
    public function available(): bool;

    /** Whether the processor can keep a card for renewals. */
    public function recurringAvailable(): bool;

    /**
     * Starts a payment and says how the reader gets to the processor's page.
     *
     * @throws RuntimeException when no processor is on or it refused to start
     */
    public function start(PaymentOrder $order): PaymentStart;

    /** The reader's browser came back: records a signed answer (or asks the processor) and returns the payment. */
    /** @param array<array-key, mixed> $query */
    public function returned(string $reference, array $query): ?PaymentView;

    /** A processor that returns to a fixed address: the reference, from the fields it signed. */
    /** @param array<array-key, mixed> $fields */
    public function returnedFrom(string $driver, array $fields): ?string;

    public function find(string $reference): ?PaymentView;

    /** Where the reader goes once the payment is settled. */
    public function returnTo(string $reference): ?string;

    /** Charges a saved card without the reader (a renewal); the answer is final. */
    public function chargeCard(PaymentOrder $order, int $cardId): PaymentView;

    /** The card a payment kept, with the reader's yes (for the renewals). */
    public function cardSavedBy(int $paymentId): ?SavedCard;

    /** @return list<SavedCard> */
    public function cards(int $readerId): array;

    /**
     * The reader's payments that came in, newest first.
     *
     * @return list<PaymentView>
     */
    public function paidBy(int $readerId, int $limit = 24): array;

    public function forgetCard(int $readerId, int $cardId): void;
}
