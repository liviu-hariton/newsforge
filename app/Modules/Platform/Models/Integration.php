<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Modules\Platform\Data\DriverFamily;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * The shop's switches and credentials for one driver. Credentials are
 * encrypted at rest and never shown back in the admin.
 *
 * @property int $id
 * @property DriverFamily $family
 * @property string $driver
 * @property bool $is_enabled
 * @property bool $is_default
 * @property bool $sandbox
 * @property array<string, mixed>|null $credentials
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['family', 'driver', 'is_enabled', 'is_default', 'sandbox', 'credentials'])]
final class Integration extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'family' => DriverFamily::class,
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
            'sandbox' => 'boolean',
            'credentials' => 'encrypted:array',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
