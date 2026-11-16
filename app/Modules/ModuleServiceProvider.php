<?php

declare(strict_types=1);

namespace App\Modules;

use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base for every module provider. A module keeps its own migrations in
 * app/Modules/<Module>/Database/Migrations; they load automatically.
 *
 * Other modules may only depend on a module's Contracts\ and Data\
 * namespaces (enforced in tests/Arch).
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $migrations = $this->path('Database/Migrations');

        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    protected function path(string $relative = ''): string
    {
        $directory = dirname((string) new ReflectionClass(static::class)->getFileName());

        return $relative === '' ? $directory : $directory.DIRECTORY_SEPARATOR.$relative;
    }
}
