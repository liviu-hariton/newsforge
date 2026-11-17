<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Newsletters\Actions\Subscribe;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Models\Subscription;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A list's subscribers: who, since when and how they agreed. Addresses added
 * here get the confirmation e-mail like any other: nobody is put on a list
 * without saying yes.
 */
final class SubscriberController
{
    public function index(Request $request, NewsletterList $list): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:190'], 'status' => ['nullable', Rule::enum(SubscriptionStatus::class)]]);
        $search = $request->string('q')->trim()->value();
        $status = $request->string('status')->value();

        return view('newsletters.admin.subscribers', [
            'list' => $list,
            'search' => $search,
            'status' => $status,
            'subscriptions' => $list->subscriptions()
                ->when($search !== '', static fn (Builder $q): Builder => $q->where('email', 'ILIKE', '%'.$search.'%'))
                ->when($status !== '', static fn (Builder $q): Builder => $q->where('status', $status))
                ->latest()->paginate(50)->withQueryString(),
        ]);
    }

    public function invite(Request $request, NewsletterList $list, Subscribe $subscribe): RedirectResponse
    {
        $request->validate(['emails' => ['required', 'string', 'max:20000']]);
        $emails = array_values(array_unique(array_filter(array_map(static fn (string $line): string => Str::lower(trim($line)), preg_split('/[\s,;]+/', $request->string('emails')->value()) ?: []), static fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false)));

        foreach (array_slice($emails, 0, 500) as $email) {
            $subscribe->handle($email, [$list->id], $list->locale, 'import');
        }

        activity('newsletters')->causedBy($this->user($request))->performedOn($list)->withProperties(['count' => count($emails)])->log('invited addresses');

        return back()->with('status', trans_choice('newsletters.admin.invited', count($emails), ['count' => count($emails)]));
    }

    /** Removes the address and its consent record (an erasure request). */
    public function destroy(Request $request, NewsletterList $list, Subscription $subscription): RedirectResponse
    {
        abort_unless($subscription->list_id === $list->id, 404);
        $subscription->delete();
        activity('newsletters')->causedBy($this->user($request))->performedOn($list)->log('removed a subscriber');

        return back()->with('status', __('newsletters.admin.removed'));
    }

    /** The confirmed addresses, as CSV (for moving to another tool). */
    public function export(Request $request, NewsletterList $list): StreamedResponse
    {
        activity('newsletters')->causedBy($this->user($request))->performedOn($list)->log('exported subscribers');

        return response()->streamDownload(static function () use ($list): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['email', 'source', 'consented_at', 'confirmed_at'], escape: '\\');

            foreach ($list->subscriptions()->where('status', SubscriptionStatus::Confirmed)->orderBy('id')->lazy() as $subscription) {
                fputcsv($out, [$subscription->email, $subscription->source, $subscription->consented_at->toIso8601String(), $subscription->confirmed_at?->toIso8601String()], escape: '\\');
            }

            fclose($out);
        }, 'newsletter-'.$list->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
