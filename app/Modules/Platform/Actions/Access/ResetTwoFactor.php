<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions\Access;

use App\Models\User;
use App\Modules\Platform\Access\AccessDenied;
use App\Modules\Platform\Access\RoleGuard;

/**
 * For someone who lost their phone and recovery codes: their two-factor
 * authentication is removed and they set it up again at the next sign-in.
 */
final readonly class ResetTwoFactor
{
    public function __construct(private RoleGuard $guard) {}

    public function handle(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            throw AccessDenied::on('user', 'own_two_factor');
        }

        if (! $this->guard->mayManage($actor, $target)) {
            throw AccessDenied::on('user', 'cannot_manage');
        }

        $target->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        activity('access')->causedBy($actor)->performedOn($target)->event('updated')->log('staff.two_factor_reset');
    }
}
