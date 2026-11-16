<?php

declare(strict_types=1);

namespace App\Modules\Platform\Drivers;

use App\Modules\Platform\Contracts\IntegrationLog;
use App\Modules\Platform\Data\DriverFamily;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class DatabaseIntegrationLog implements IntegrationLog
{
    public function record(
        DriverFamily $family,
        string $driver,
        string $operation,
        ?string $reference = null,
        ?array $request = null,
        ?array $response = null,
        ?int $status = null,
        ?int $durationMs = null,
        ?string $error = null,
    ): void {
        try {
            DB::table('integration_logs')->insert([
                'family' => $family->value,
                'driver' => $driver,
                'operation' => $operation,
                'reference' => $reference,
                'request' => $request === null ? null : json_encode(Redactor::redact($request), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'response' => $response === null ? null : json_encode(Redactor::redact($response), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'status' => $status,
                'duration_ms' => $durationMs,
                'error' => $error,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Could not write an integration log entry.', ['family' => $family->value, 'driver' => $driver, 'operation' => $operation, 'error' => $exception->getMessage()]);
        }
    }
}
