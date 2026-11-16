<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The fixed permission catalog. A permission exists because some code
 * enforces it: a newsroom composes them into roles but never invents one.
 * Code checks permissions, never role names.
 *
 * Adding a permission: a case here, its group, its default roles, and the
 * Romanian and English labels in lang/{ro,en}/permissions.php; then
 * `php artisan permissions:sync` (the deploy runs it). Owner and
 * Administrator always hold every permission.
 */
enum Permission: string
{
    // Access
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';

    // Settings
    case SettingsManage = 'settings.manage';
    case SchedulerManage = 'scheduler.manage';

    // Content
    case TaxonomyManage = 'taxonomy.manage';
    case MediaUpload = 'media.upload';
    case MediaManage = 'media.manage';

    // System
    case SystemView = 'system.view';

    public function group(): PermissionGroup
    {
        return match ($this) {
            self::UsersManage, self::RolesManage => PermissionGroup::Access,
            self::SettingsManage, self::SchedulerManage => PermissionGroup::Settings,
            self::TaxonomyManage, self::MediaUpload, self::MediaManage => PermissionGroup::Content,
            self::SystemView => PermissionGroup::System,
        };
    }

    /**
     * System roles that receive this permission when it first appears (or
     * when the role is first created). Owner and Administrator are implied.
     *
     * @return list<SystemRole>
     */
    public function defaultRoles(): array
    {
        return match ($this) {
            self::UsersManage, self::RolesManage, self::SettingsManage, self::SchedulerManage, self::SystemView => [],
            self::TaxonomyManage => [SystemRole::EditorInChief, SystemRole::DeskEditor],
            self::MediaUpload => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::CopyEditor, SystemRole::Reporter, SystemRole::Photographer, SystemRole::Contributor],
            self::MediaManage => [SystemRole::EditorInChief, SystemRole::DeskEditor, SystemRole::Photographer],
        };
    }

    /**
     * Read from the `names` array directly: the translator splits keys on
     * dots, so `permissions.names.users.manage` would not resolve.
     */
    public function label(): string
    {
        $names = __('permissions.names');

        return is_array($names) && is_string($names[$this->value] ?? null) ? $names[$this->value] : $this->value;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $permission): string => $permission->value, self::cases());
    }
}
