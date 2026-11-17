<?php

declare(strict_types=1);

namespace App\Modules\Newsletters\Jobs;

use App\Modules\Newsletters\Contracts\EmailServiceProvider;
use App\Modules\Newsletters\Data\SubscriptionStatus;
use App\Modules\Newsletters\Models\Issue;
use App\Modules\Newsletters\Support\IssueEmails;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * Sends the next batch of an issue's deliveries, then queues itself again
 * until none are left. Each delivery is claimed (queued → sending) before it
 * goes out, so a retry or a crash never sends anyone the same issue twice;
 * addresses that left the list since the issue was scheduled are skipped.
 */
#[Tries(3)]
final class SendIssue implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public const int BATCH = 100;

    public function __construct(public readonly int $issueId) {}

    public function handle(EmailServiceProvider $esp, IssueEmails $emails): void
    {
        $issue = Issue::query()->with('list')->find($this->issueId);

        if (! $issue instanceof Issue || $issue->status !== 'sending') {
            return;
        }

        $claimed = DB::transaction(static function () use ($issue): array {
            $rows = DB::table('newsletter_deliveries')
                ->join('newsletter_subscriptions', 'newsletter_subscriptions.id', '=', 'newsletter_deliveries.subscription_id')
                ->where('newsletter_deliveries.issue_id', $issue->id)->where('newsletter_deliveries.status', 'queued')
                ->orderBy('newsletter_deliveries.id')->limit(self::BATCH)->lock('for update of newsletter_deliveries skip locked')
                ->get(['newsletter_deliveries.id', 'newsletter_deliveries.subscription_id', 'newsletter_subscriptions.email', 'newsletter_subscriptions.status as subscription_status'])->all();
            DB::table('newsletter_deliveries')->whereIn('id', array_map(static fn (object $row): mixed => $row->id ?? 0, $rows))->update(['status' => 'sending']);

            return $rows;
        });

        $stories = $emails->stories($issue);
        $send = [];
        $skipped = [];

        foreach ($claimed as $row) {
            $id = is_numeric($row->id ?? null) ? (int) $row->id : 0;

            if (($row->subscription_status ?? null) !== SubscriptionStatus::Confirmed->value) {
                $skipped[] = $id;

                continue;
            }

            $send[$id] = $emails->for($issue, is_string($row->email ?? null) ? $row->email : '', is_numeric($row->subscription_id ?? null) ? (int) $row->subscription_id : null, $stories);
        }

        if ($skipped !== []) {
            DB::table('newsletter_deliveries')->whereIn('id', $skipped)->update(['status' => 'skipped']);
        }

        foreach (array_map(null, array_keys($send), $send !== [] ? $esp->send(array_values($send)) : []) as [$deliveryId, $result]) {
            if ($deliveryId === null || $result === null) {
                continue;
            }

            DB::table('newsletter_deliveries')->where('id', $deliveryId)->update([
                'status' => $result->sent ? 'sent' : 'failed',
                'provider_id' => $result->providerId,
                'error' => $result->error,
                'sent_at' => $result->sent ? now() : null,
            ]);
        }

        if (DB::table('newsletter_deliveries')->where('issue_id', $issue->id)->where('status', 'queued')->exists()) {
            dispatch(new self($issue->id));

            return;
        }

        $counts = DB::table('newsletter_deliveries')->where('issue_id', $issue->id)->selectRaw("count(*) filter (where status = 'sent') as sent, count(*) filter (where status = 'failed') as failed")->first();
        $issue->update([
            'status' => 'sent',
            'sent_at' => now(),
            'delivered' => is_object($counts) && is_numeric($counts->sent ?? null) ? (int) $counts->sent : 0,
            'failed' => is_object($counts) && is_numeric($counts->failed ?? null) ? (int) $counts->failed : 0,
        ]);
    }
}
