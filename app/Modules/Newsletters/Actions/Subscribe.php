<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Actions;

use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\NewsletterList;
use App\Modules\Newsletters\Models\Subscription;
use App\Modules\Newsletters\Support\Emails;
use App\Modules\Newsletters\Support\Links;
use App\Modules\Platform\Data\NewsroomIdentity;
use Illuminate\Support\Str;

/**
 * Subscribes an address to lists. Double opt-in: the subscriptions wait until
 * the link in one confirmation e-mail is opened, unless the address is
 * already proved (a reader's confirmed account address). An address that
 * bounced stays off; one already confirmed is left as it is.
 */
final readonly class Subscribe
{
    public function __construct(private EmailServiceProvider $esp, private Emails $emails, private Links $links) {}

    /**
     * @param  list<int>  $listIds
     * @return list<int> the lists now waiting for confirmation
     */
    public function handle(string $email, array $listIds, string $locale, string $source, ?int $readerId = null, bool $proved = false): array
    {
        $email = Str::lower(trim($email));
        $lists = NewsletterList::query()->whereKey($listIds)->whereNull('archived_at')->get();
        $pending = [];

        foreach ($lists as $list) {
            $subscription = Subscription::query()->firstOrNew(['list_id' => $list->id, 'email' => $email]);

            if ($subscription->exists && in_array($subscription->status, [SubscriptionStatus::Confirmed, SubscriptionStatus::Bounced], true)) {
                continue;
            }

            $subscription->fill([
                // Tied to a reader account only when the account proved this address.
                'reader_id' => $proved && $readerId !== null ? $readerId : $subscription->reader_id,
                'status' => $proved ? SubscriptionStatus::Confirmed : SubscriptionStatus::Pending,
                'source' => $source,
                'consented_at' => now(),
                'confirmed_at' => $proved ? now() : null,
                'unsubscribed_at' => null,
            ])->save();

            if (! $proved) {
                $pending[] = $subscription;
            }
        }

        if ($pending !== []) {
            $ids = array_map(static fn (Subscription $s): int => $s->id, $pending);
            $this->esp->send([$this->emails->make('newsletters.mail.confirm', 'newsletters.mail.confirm-text', $email, static fn (NewsroomIdentity $newsroom): string => (string) __('newsletters.mail.confirm_subject', ['newsroom' => $newsroom->name]), $locale, [
                'lists' => array_map(static fn (Subscription $s): string => $lists->firstWhere('id', $s->list_id)->name ?? '', $pending),
                'url' => $this->links->confirm($ids, $locale),
            ], reference: 'confirm-'.$ids[0])]);
        }

        return array_values(array_map(static fn (Subscription $s): int => $s->list_id, $pending));
    }
}
