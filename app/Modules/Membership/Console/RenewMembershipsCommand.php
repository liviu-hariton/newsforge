<?php

declare(strict_types=1);

namespace App\Modules\Membership\Console;

use App\Modules\Membership\Data\MembershipStatus;
use App\Modules\Membership\Engine\Lifecycle;
use App\Modules\Membership\Models\Membership;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/** Every hour: memberships whose period is over are renewed (or ended when cancelled to the end), and due retries run. */
#[Description('Renew memberships whose period is over and retry unpaid renewals')]
#[Signature('memberships:renew')]
final class RenewMembershipsCommand extends Command
{
    public function handle(Lifecycle $lifecycle): int
    {
        $due = Membership::query()->with('plan')
            ->where(static fn (Builder $q): Builder => $q
                ->where(static fn (Builder $q): Builder => $q->where('status', MembershipStatus::Active)->where('current_period_end', '<=', now()))
                ->orWhere(static fn (Builder $q): Builder => $q->where('status', MembershipStatus::PastDue)->where('next_attempt_at', '<=', now())))
            ->orderBy('current_period_end')->limit(500)->get();

        foreach ($due as $membership) {
            $lifecycle->renew($membership);
        }

        $this->info(sprintf('%d membership(s) handled.', $due->count()));

        return self::SUCCESS;
    }
}
