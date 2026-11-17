<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Groups of the permission catalog, in the order the roles screen shows them.
 * Modules add their group with their first permission.
 */
enum PermissionGroup: string
{
    case Access = 'access';
    case Settings = 'settings';
    case Content = 'content';
    case Readers = 'readers';
    case System = 'system';

    public function label(): string
    {
        $label = __('permissions.groups.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return array_values(array_filter(Permission::cases(), fn (Permission $permission): bool => $permission->group() === $this));
    }
}
