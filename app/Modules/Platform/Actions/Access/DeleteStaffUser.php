<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Models\User;
use App\Modules\Platform\Access\AccessDenied;
use App\Modules\Platform\Access\RoleGuard;

final readonly class DeleteStaffUser
{
    public function __construct(private RoleGuard $guard) {}

    public function handle(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw AccessDenied::on('user', 'not_yourself');
        }

        if (! $this->guard->mayManage($actor, $target)) {
            throw AccessDenied::on('user', 'cannot_manage');
        }

        if ($this->guard->isLastOwner($target)) {
            throw AccessDenied::on('user', 'last_owner');
        }

        activity('access')->causedBy($actor)->performedOn($target)->event('deleted')
            ->withProperties(['email' => $target->email])
            ->log('staff.deleted');

        $target->delete();
    }
}
