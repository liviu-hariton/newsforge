<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Actions;

use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Jobs\SendIssue;
use App\Modules\Newsletters\Models\Issue;
use Illuminate\Support\Facades\DB;

/** Turns a due issue into one delivery per confirmed subscriber, once, and starts the sending. */
final readonly class StartSending
{
    public function handle(Issue $issue): void
    {
        $started = DB::transaction(static function () use ($issue): bool {
            $locked = Issue::query()->whereKey($issue->id)->lockForUpdate()->first();

            if (! $locked instanceof Issue || $locked->status !== 'scheduled') {
                return false;
            }

            DB::statement(
                "insert into newsletter_deliveries (issue_id, subscription_id, status) select ?, id, 'queued' from newsletter_subscriptions where list_id = ? and status = ? on conflict do nothing",
                [$locked->id, $locked->list_id, SubscriptionStatus::Confirmed->value],
            );
            $locked->update(['status' => 'sending', 'started_at' => now(), 'recipients' => DB::table('newsletter_deliveries')->where('issue_id', $locked->id)->count()]);

            return true;
        });

        if ($started) {
            dispatch(new SendIssue($issue->id));
        }
    }
}
