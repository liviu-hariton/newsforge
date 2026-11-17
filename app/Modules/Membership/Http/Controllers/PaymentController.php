<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Membership\Contracts\Payments;
use App\Modules\Membership\Data\PaymentOutcome;
use App\Modules\Membership\Data\PaymentView;
use App\Modules\Membership\Payments\Drivers\DemoPaymentDriver;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/**
 * The reader coming back from the processor, and the demo processor's page.
 * The reader lands on the page that asked for the payment, which reads its
 * outcome by reference.
 */
final class PaymentController
{
    public function returned(Request $request, Payments $payments, string $reference): RedirectResponse
    {
        $payment = $payments->returned($reference, $request->query());
        abort_unless($payment instanceof PaymentView, 404);

        return redirect()->to($this->landing($payments->returnTo($reference) ?? url('/'), $reference));
    }

    /** Banks that come back to one fixed address: the fields they signed name the payment. */
    public function back(Request $request, Payments $payments, string $driver): RedirectResponse
    {
        $reference = $payments->returnedFrom($driver, [...$request->query(), ...$request->post()]);
        abort_unless($reference !== null, 404);

        return redirect()->to($this->landing($payments->returnTo($reference) ?? url('/'), $reference));
    }

    public function demo(Request $request, Payments $payments, string $reference): Response
    {
        $payment = $this->awaitingDemo($reference, $payments);

        return response()->view('membership.payments.demo', [
            'payment' => $payment,
            'decide' => URL::temporarySignedRoute('payments.demo.decide', now()->addHours(2), ['reference' => $reference, 'return' => $request->string('return')->value()]),
        ])->header('Cache-Control', 'no-store');
    }

    public function decide(Request $request, Payments $payments, string $reference): RedirectResponse
    {
        $this->awaitingDemo($reference, $payments);
        $outcome = $request->string('outcome')->value() === PaymentOutcome::Paid->value ? PaymentOutcome::Paid : PaymentOutcome::Declined;
        $return = $request->string('return')->value();
        abort_unless(str_starts_with($return, url('/').'/'), 403);

        return redirect()->away($return.(str_contains($return, '?') ? '&' : '?').http_build_query([
            'demo_outcome' => $outcome->value,
            'demo_signature' => DemoPaymentDriver::sign($reference, $outcome->value),
        ]));
    }

    private function landing(string $to, string $reference): string
    {
        return $to.(str_contains($to, '?') ? '&' : '?').'payment='.rawurlencode($reference);
    }

    private function awaitingDemo(string $reference, Payments $payments): PaymentView
    {
        $payment = $payments->find($reference);
        // Only while the demo processor is switched on: a demo link must never pay anything real.
        abort_unless($payment instanceof PaymentView && $payment->driver === DemoPaymentDriver::KEY && $payment->outcome->isOpen()
            && resolve(Drivers::class)->isEnabled(DriverFamily::Payment, DemoPaymentDriver::KEY), 404);

        return $payment;
    }
}
