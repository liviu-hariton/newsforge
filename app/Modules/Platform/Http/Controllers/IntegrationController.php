<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Controllers;

use App\Modules\Platform\Actions\SaveIntegration;
use App\Modules\Platform\Contracts\ChecksConnection;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Http\Requests\IntegrationRequest;
use App\Modules\Platform\Models\Integration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Settings → Integrations: which drivers the shop uses, their credentials and a connection test. */
final class IntegrationController
{
    public function index(Drivers $drivers): View
    {
        $integrations = Integration::query()->get()->keyBy(static fn (Integration $integration): string => $integration->family->value.'.'.$integration->driver);

        return view('platform.settings.integrations.index', [
            'families' => array_map(static fn (DriverFamily $family): array => ['family' => $family, 'drivers' => $drivers->definitions($family)], DriverFamily::cases()),
            'integrations' => $integrations,
        ]);
    }

    public function edit(Request $request, string $family, string $driver, Drivers $drivers): View
    {
        $definition = $this->definition($family, $driver, $drivers);
        $integration = Integration::query()->firstOrNew(['family' => $definition->family, 'driver' => $definition->key]);
        $report = $request->session()->get('integration_report');

        return view('platform.settings.integrations.edit', [
            'definition' => $definition,
            'integration' => $integration,
            'stored' => array_keys(array_filter($integration->credentials ?? [], static fn (mixed $value): bool => $value !== null && $value !== '')),
            'testable' => is_subclass_of($definition->class, ChecksConnection::class),
            // Sign-in providers call back to the reader pages; the others post to the webhook.
            'webhook' => $definition->family === DriverFamily::SignIn ? url('account/connect/'.$definition->key.'/callback') : route('webhooks', ['family' => $definition->family->value, 'driver' => $definition->key]),
            'callback' => $definition->family === DriverFamily::SignIn,
            'report' => is_array($report) ? CheckReport::fromArray($report) : null,
        ]);
    }

    public function update(IntegrationRequest $request, string $family, string $driver, Drivers $drivers, SaveIntegration $save): RedirectResponse
    {
        $definition = $this->definition($family, $driver, $drivers);
        $save->handle($definition, $request->switches(), $request->credentials($definition));

        return to_route('admin.settings.integrations.edit', [$definition->family->value, $definition->key])->with('status', __('platform.integrations.saved', ['name' => $definition->name]));
    }

    public function test(string $family, string $driver, Drivers $drivers): RedirectResponse
    {
        $definition = $this->definition($family, $driver, $drivers);
        $instance = $drivers->make($definition->family, $definition->key, ChecksConnection::class);

        return back()->with('integration_report', $instance->checkConnection()->toArray());
    }

    private function definition(string $family, string $driver, Drivers $drivers): DriverDefinition
    {
        $kind = DriverFamily::from($family);
        $definition = $drivers->definition($kind, $driver);
        abort_unless($definition instanceof DriverDefinition, 404);

        return $definition;
    }
}
