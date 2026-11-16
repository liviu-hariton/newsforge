<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Enums\SystemRole;
use Override;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property SystemRole|null $system_key
 */
final class Role extends SpatieRole
{
    public function isSystem(): bool
    {
        return $this->system_key instanceof SystemRole;
    }

    public function isOwner(): bool
    {
        return $this->system_key === SystemRole::Owner;
    }

    public function holdsEverything(): bool
    {
        return $this->system_key?->holdsEverything() ?? false;
    }

    /**
     * System roles show their translated name; roles the newsroom created show theirs.
     */
    public function label(): string
    {
        return $this->system_key?->label() ?? $this->name;
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'system_key' => SystemRole::class,
        ];
    }
}
