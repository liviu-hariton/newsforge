<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Membership\Access\GroupAccess;
use App\Modules\Membership\Models\Group;
use App\Modules\Membership\Models\GroupInvite;
use App\Modules\Membership\Models\GroupMember;
use Illuminate\Support\Facades\DB;

/** A signed-in reader takes the seat an invitation offers. */
final readonly class JoinGroup
{
    public const string JOINED = 'joined';

    public const string ALREADY = 'already';

    public const string FULL = 'full';

    public const string INVALID = 'invalid';

    public function invite(string $token): ?GroupInvite
    {
        return GroupInvite::query()->with('group')->where('token_hash', hash('sha256', $token))->first();
    }

    public function handle(string $token, int $readerId): string
    {
        return DB::transaction(function () use ($token, $readerId): string {
            $invite = GroupInvite::query()->with('group')->where('token_hash', hash('sha256', $token))->lockForUpdate()->first();

            if (! $invite instanceof GroupInvite || ! $invite->isOpen() || ! $invite->group->isCurrent()) {
                return self::INVALID;
            }

            // Locked while the seats are counted, so two people cannot take the last seat at once.
            $group = Group::query()->whereKey($invite->group_id)->lockForUpdate()->firstOrFail();

            if (GroupMember::query()->where('group_id', $group->id)->where('reader_id', $readerId)->exists()) {
                $invite->forceFill(['accepted_at' => now(), 'reader_id' => $readerId])->save();

                return self::ALREADY;
            }

            if (! $group->hasSeatFor(GroupMember::query()->where('group_id', $group->id)->count())) {
                return self::FULL;
            }

            GroupMember::query()->create(['group_id' => $group->id, 'reader_id' => $readerId, 'via' => 'invite', 'created_at' => now()]);
            $invite->forceFill(['accepted_at' => now(), 'reader_id' => $readerId])->save();
            GroupAccess::forget();

            return self::JOINED;
        });
    }
}
