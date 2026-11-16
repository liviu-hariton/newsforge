<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Models\Integration;
use Illuminate\Support\Facades\DB;

/** Saves a driver's switches and credentials; one default per family. */
final readonly class SaveIntegration
{
    /**
     * @param  array{is_enabled: bool, is_default: bool, sandbox: bool}  $switches
     * @param  array<string, mixed>  $credentials
     */
    public function handle(DriverDefinition $definition, array $switches, array $credentials): Integration
    {
        return DB::transaction(static function () use ($definition, $switches, $credentials): Integration {
            if ($switches['is_default']) {
                Integration::query()->where('family', $definition->family)->where('driver', '!=', $definition->key)->update(['is_default' => false]);
            }

            return Integration::query()->updateOrCreate(
                ['family' => $definition->family, 'driver' => $definition->key],
                [...$switches, 'sandbox' => $definition->sandbox && $switches['sandbox'], 'credentials' => $credentials],
            );
        });
    }
}
