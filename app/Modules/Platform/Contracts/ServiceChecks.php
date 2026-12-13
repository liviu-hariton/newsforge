<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

use App\Modules\Platform\Data\CheckReport;
use App\Modules\Platform\Data\ServiceCheck;
use Closure;

/**
 * The services a newsroom depends on, each with a live test (the install
 * wizard's services step, `newsforge:install`). Modules add theirs: Platform
 * Redis and storage, Search the search engine.
 */
interface ServiceChecks
{
    /**
     * @param  string  $label  translation key of the service's name
     * @param  Closure(): CheckReport  $test
     */
    public function add(string $key, string $label, Closure $test, int $order = 50): void;

    /** @return list<ServiceCheck> every test run now, by order */
    public function run(): array;
}
