<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The staff roles every newsroom starts with (PLAN › Admin, roles and
 * permissions). They are data the owner can edit, except that Owner and
 * Administrator always hold every permission and system roles cannot be
 * deleted. Readers have their own accounts (Audience module), not a role here.
 */
enum SystemRole: string
{
    case Owner = 'owner';
    case Administrator = 'administrator';
    case EditorInChief = 'editor_in_chief';
    case DeskEditor = 'desk_editor';
    case CopyEditor = 'copy_editor';
    case Reporter = 'reporter';
    case Photographer = 'photographer';
    case Contributor = 'contributor';
    case Moderator = 'moderator';
    case AudienceManager = 'audience_manager';
    case AdManager = 'ad_manager';
    case Accountant = 'accountant';

    /**
     * Owner and Administrator hold the whole catalog, new permissions included.
     * Only an Owner may manage other Owners.
     */
    public function holdsEverything(): bool
    {
        return in_array($this, [self::Owner, self::Administrator], true);
    }

    /**
     * @return list<Permission>
     */
    public function defaultPermissions(): array
    {
        if ($this->holdsEverything()) {
            return Permission::cases();
        }

        return array_values(array_filter(
            Permission::cases(),
            fn (Permission $permission): bool => in_array($this, $permission->defaultRoles(), true),
        ));
    }

    public function label(): string
    {
        $label = __('permissions.roles.'.$this->value);

        return is_string($label) ? $label : $this->value;
    }
}
