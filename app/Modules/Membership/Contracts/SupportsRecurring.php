<?php

declare(strict_types=1);

namespace App\Modules\Membership\Contracts;

use App\Modules\Membership\Data\CardToken;
use App\Modules\Membership\Data\PaymentRequest;
use App\Modules\Membership\Data\PaymentResult;

/**
 * A processor that can keep a card and charge it again without the buyer
 * (PLAN › Subscriptions): with `PaymentRequest::$saveCard` its paid result
 * carries a CardToken; charge() is the merchant-initiated payment.
 */
interface SupportsRecurring
{
    /** Charges a saved card now; the result is final (paid or declined), or asks the buyer to authenticate (declined, `authentication_required`). */
    public function charge(PaymentRequest $request, CardToken $card): PaymentResult;
}
