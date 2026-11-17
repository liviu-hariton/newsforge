<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Newsletters\Actions\Subscribe;
use App\Modules\Newsletters\Actions\Unsubscribe;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Newsletters\Support\Ids;
use App\Modules\Newsletters\Support\Links;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** My account → Newsletters: the lists of the reader's edition, on or off for the account's address. */
final readonly class AccountController
{
    public function __construct(private ReaderAccounts $readers, private ReaderPages $pages, private Links $links, private Editions $editions) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->readers->current();

        if (! $reader instanceof ReaderView) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->to($this->pages->url('login', $locale));
        }

        // Subscriptions belong to an address: only an account that proved it may see or change them.
        $pending = $reader->verified ? Subscription::query()->where('email', $reader->email)->where('status', SubscriptionStatus::Pending)->pluck('list_id')->all() : [];

        return response()->view('newsletters.public.account', [
            'locale' => $locale,
            'pages' => $this->pages,
            'reader' => $reader,
            'section' => 'newsletters',
            'title' => __('newsletters.account.title'),
            'lists' => PublicController::lists($locale),
            'subscribed' => $reader->verified ? PublicController::confirmedLists($reader->email) : [],
            'pending' => Ids::of($pending),
            'action' => $this->links->account($locale),
        ])->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, Subscribe $subscribe, Unsubscribe $unsubscribe): RedirectResponse
    {
        $locale = $this->locale($request);
        $reader = $this->readers->current();
        abort_unless($reader instanceof ReaderView && $reader->verified, 403);
        $available = PublicController::lists($locale)->modelKeys();
        $request->validate(['lists' => ['array'], 'lists.*' => ['integer', Rule::in($available)]]);
        $wanted = Ids::of($request->input('lists', []));
        $current = PublicController::confirmedLists($reader->email);

        $subscribe->handle($reader->email, array_values(array_diff($wanted, $current)), $locale, 'account', $reader->id, true);

        foreach (Subscription::query()->where('email', $reader->email)->whereIn('list_id', array_values(array_diff($available, $wanted)))->get() as $subscription) {
            $unsubscribe->handle($subscription);
        }

        return redirect()->to($this->links->account($locale))->with('reader_status', __('newsletters.account.saved'));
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
