<?php

declare(strict_types=1);

namespace App\Modules\Platform\Install;

use App\Modules\Platform\Contracts\ServiceChecks;
use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\CheckStep;
use App\Modules\Platform\Data\ServiceCheck;
use Closure;
use Throwable;

final class ServiceRegistry implements ServiceChecks
{
    /** @var array<string, array{label: string, test: Closure(): CheckReport, order: int}> */
    private array $checks = [];

    public function add(string $key, string $label, Closure $test, int $order = 50): void
    {
        $this->checks[$key] = ['label' => $label, 'test' => $test, 'order' => $order];
    }

    public function run(): array
    {
        $checks = $this->checks;
        uasort($checks, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
        $results = [];

        foreach ($checks as $key => $check) {
            try {
                $report = ($check['test'])();
            } catch (Throwable $throwable) {
                // A test that throws is a failed test, never a broken wizard.
                $report = new CheckReport([new CheckStep('error', CheckStep::FAILED, $throwable->getMessage())], 'platform.install.services.steps');
            }

            $label = __($check['label']);
            $results[] = new ServiceCheck($key, is_string($label) ? $label : $key, $report);
        }

        return $results;
    }
}
