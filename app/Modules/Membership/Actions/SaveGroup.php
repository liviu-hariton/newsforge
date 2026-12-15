<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Membership\Access\GroupAccess;
use App\Modules\Membership\Models\Group;

/** Creates or changes a group plan; the access policy reads the change at once. */
final readonly class SaveGroup
{
    /** @param  array{name: string, contact_name: string|null, contact_email: string|null, seats: int|null, email_domains: list<string>, ip_ranges: list<string>, starts_on: string, ends_on: string|null, is_active: bool, notes: string|null}  $data */
    public function handle(Group $group, array $data): Group
    {
        $group->fill($data)->save();
        GroupAccess::forget();

        return $group;
    }

    public function delete(Group $group): void
    {
        $group->delete();
        GroupAccess::forget();
    }
}
