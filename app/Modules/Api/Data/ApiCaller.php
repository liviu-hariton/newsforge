<?php

declare(strict_types=1);

namespace App\Modules\Api\Data;

use App\Models\User;

/**
 * Who is calling: the API key's scopes and the staff member it acts as (the
 * person who created it). A write needs both the scope and that person's
 * permission at the time of the call: a key is never more than its creator.
 */
final readonly class ApiCaller
{
    /** @param  list<string>  $scopes */
    public function __construct(
        public User $user,
        public array $scopes,
        public int $keyId,
    ) {}

    public function has(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }

    public function permits(string $permission): bool
    {
        return $this->user->can($permission);
    }
}
