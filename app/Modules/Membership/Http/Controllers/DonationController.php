<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers;

use App\Modules\Membership\Engine\Donations;
use App\Modules\Membership\Models\Donation;
use App\Modules\Membership\Support\MembershipPages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A monthly gift's own page, reached from the link in its e-mails: what it is,
 * when it is next charged, and a button to stop it. The link is the proof;
 * there is no account to sign in to. Never indexed, never cached.
 */
final readonly class DonationController
{
    public function __construct(private Donations $donations, private MembershipPages $pages) {}

    public function show(Request $request): Response
    {
        $donation = $this->donation($request);

        return response()->view('membership.public.donation', [
            'donation' => $donation,
            'locale' => $donation->locale,
            'stop' => route('membership.donation.stop', ['donation' => $donation->id, 'hash' => (string) $request->route('hash')]),
            'donate' => $this->pages->url('donate', $donation->locale),
        ])->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function stop(Request $request): RedirectResponse
    {
        $donation = $this->donation($request);

        if ($donation->status === 'active') {
            $this->donations->cancel($donation);
        }

        return redirect()->to($this->donations->manageUrl($donation))->with('donation_status', __('membership.donate.stopped', [], $donation->locale));
    }

    /** A new link by e-mail, for a donor who lost the first one; the answer is the same whether or not there is a gift. */
    public function link(Request $request): RedirectResponse
    {
        $request->validateWithBag('donation_link', ['link_email' => ['required', 'email:rfc', 'max:190']], [], ['link_email' => mb_strtolower((string) __('audience.fields.email'))]);
        $this->donations->sendLinks($request->string('link_email')->value());

        return back()->with('donation_status', __('membership.donate.link_sent'));
    }

    private function donation(Request $request): Donation
    {
        $id = $request->route('donation');
        $hash = $request->route('hash');
        $donation = is_numeric($id) ? Donation::query()->whereKey((int) $id)->where('frequency', 'monthly')->first() : null;
        abort_unless($donation instanceof Donation && is_string($hash) && $this->donations->isManageHash($donation, $hash), 404);
        app()->setLocale($donation->locale);

        return $donation;
    }
}
