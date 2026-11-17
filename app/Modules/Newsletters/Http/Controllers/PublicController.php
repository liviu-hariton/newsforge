<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Content\Contracts\Pages;
use App\Modules\Newsletters\Actions\Subscribe;
use App\Modules\Newsletters\Actions\Unsubscribe;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Newsletters\Support\Ids;
use App\Modules\Newsletters\Support\Links;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The newsletters page, double opt-in and unsubscribing. The answer to a
 * subscription is the same whether or not the address was already on a list.
 */
final readonly class PublicController
{
    public function __construct(private Links $links, private Editions $editions, private ReaderAccounts $readers) {}

    public function show(Request $request, Pages $pages): Response
    {
        $locale = $this->locale($request);
        $reader = $this->readers->current();

        return response()->view('newsletters.public.page', [
            'locale' => $locale,
            'lists' => self::lists($locale),
            'action' => $this->links->url($locale),
            'canonical' => $this->links->url($locale),
            'reader' => $reader,
            // Only an account that proved its address sees that address's subscriptions.
            'subscribed' => $reader instanceof ReaderView && $reader->verified ? self::confirmedLists($reader->email) : [],
            'privacy' => $pages->trustLinks($locale)['privacy']['url'] ?? null,
        ]);
    }

    public function subscribe(Request $request, Subscribe $subscribe): RedirectResponse
    {
        $locale = $this->locale($request);
        $listIds = self::lists($locale)->modelKeys();
        $request->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            'lists' => ['required', 'array', 'min:1'],
            'lists.*' => ['integer', Rule::in($listIds)],
            'consent' => ['accepted'],
        ], [], ['email' => mb_strtolower((string) __('newsletters.public.email')), 'lists' => mb_strtolower((string) __('newsletters.public.lists')), 'consent' => mb_strtolower((string) __('newsletters.public.consent_short'))]);

        if ($request->filled('website')) {
            return back()->with('newsletter_status', __('newsletters.public.check_inbox', ['email' => $request->string('email')->value()]));
        }

        $email = Str::lower(trim($request->string('email')->value()));
        $reader = $this->readers->current();
        $proved = $reader instanceof ReaderView && $reader->verified && $reader->email === $email;

        // A few confirmation e-mails an hour per address, so nobody floods someone's inbox from here.
        if ($proved || RateLimiter::attempt('newsletter-subscribe:'.$email, 3, static fn (): bool => true, 3600)) {
            $subscribe->handle($email, Ids::of($request->input('lists')), $locale, $proved ? 'account' : 'form', $reader?->id, $proved);
        }

        return back()->with('newsletter_status', $proved ? __('newsletters.public.subscribed') : __('newsletters.public.check_inbox', ['email' => $email]));
    }

    public function confirm(Request $request): Response
    {
        abort_unless($request->hasValidSignature() === true, 403);
        $ids = Ids::of(explode('.', $request->string('s')->value()));
        $subscriptions = Subscription::query()->with('list')->whereKey($ids)->get();
        $locale = $subscriptions->first()?->list->locale ?? $this->editions->default();
        app()->setLocale($locale);

        foreach ($subscriptions as $subscription) {
            if ($subscription->status === SubscriptionStatus::Pending) {
                $subscription->update(['status' => SubscriptionStatus::Confirmed, 'confirmed_at' => now()]);
            }
        }

        return response()->view('newsletters.public.done', [
            'title' => __('newsletters.public.confirmed_title'),
            'text' => __('newsletters.public.confirmed_text', ['lists' => $subscriptions->filter(static fn (Subscription $s): bool => $s->status === SubscriptionStatus::Confirmed)->map(static fn (Subscription $s): string => $s->list->name)->join(', ')]),
            'locale' => $locale,
            'back' => $this->links->url($locale),
        ]);
    }

    /** The page behind the unsubscribe link: one button (a link a mail scanner opens unsubscribes no one). */
    public function showUnsubscribe(Request $request): Response
    {
        $subscription = $this->subscription($request);
        app()->setLocale($subscription->list->locale);

        return response()->view('newsletters.public.unsubscribe', [
            'subscription' => $subscription,
            'locale' => $subscription->list->locale,
            'action' => $this->links->unsubscribe($subscription->id),
            'done' => $subscription->status === SubscriptionStatus::Unsubscribed,
        ])->header('Cache-Control', 'no-store');
    }

    /** The button, and one-click unsubscribe from the mail program (RFC 8058): no session, no token. */
    public function unsubscribe(Request $request, Unsubscribe $unsubscribe): Response
    {
        $subscription = $this->subscription($request);
        $unsubscribe->handle($subscription);
        app()->setLocale($subscription->list->locale);

        return response()->view('newsletters.public.unsubscribe', [
            'subscription' => $subscription,
            'locale' => $subscription->list->locale,
            'action' => $this->links->unsubscribe($subscription->id),
            'done' => true,
        ])->header('Cache-Control', 'no-store');
    }

    /** @return Collection<int, NewsletterList> */
    public static function lists(string $locale): Collection
    {
        return NewsletterList::query()->where('locale', $locale)->where('is_public', true)->whereNull('archived_at')->orderBy('position')->orderBy('name')->get();
    }

    /** @return list<int> */
    public static function confirmedLists(string $email): array
    {
        return Ids::of(Subscription::query()->where('email', $email)->where('status', SubscriptionStatus::Confirmed)->pluck('list_id'));
    }

    private function subscription(Request $request): Subscription
    {
        $id = $request->route('id');
        $hash = $request->route('hash');
        $id = is_numeric($id) ? (int) $id : 0;
        abort_unless(is_string($hash) && hash_equals(Links::hash($id), $hash), 404);

        return Subscription::query()->with('list')->findOrFail($id);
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
