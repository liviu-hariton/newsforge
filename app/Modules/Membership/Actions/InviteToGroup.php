<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Membership\Models\Group;
use App\Modules\Membership\Models\GroupInvite;
use App\Modules\Membership\Notifications\GroupInvitation;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Sends each address a link to take a seat. The link works once, for 30
 * days; whoever opens it signed in gets the seat. Addresses that already
 * have an open invitation are skipped.
 */
final readonly class InviteToGroup
{
    /**
     * @param  list<string>  $emails
     * @return int how many were sent
     */
    public function handle(Group $group, array $emails, string $locale): int
    {
        $sent = 0;

        foreach (array_unique(array_map(mb_strtolower(...), $emails)) as $email) {
            $open = GroupInvite::query()->where('group_id', $group->id)->where('email', $email)->whereNull('accepted_at')->where('expires_at', '>', now())->exists();

            if ($open) {
                continue;
            }

            $token = Str::random(48);
            GroupInvite::query()->create([
                'group_id' => $group->id,
                'email' => $email,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(GroupInvite::DAYS),
            ]);
            Notification::route('mail', $email)->notify(new GroupInvitation($group->name, $token, $locale));
            $sent++;
        }

        return $sent;
    }
}
