<?php

declare(strict_types=1);

use App\Modules\Modules;
use App\Modules\ModuleServiceProvider;

/*
| A module may use another module only through its Contracts\ and Data\
| namespaces. Everything else (models, Actions, events, drivers) is private
| to the module that owns it.
*/
foreach (Modules::names() as $module) {
    $others = array_values(array_diff(Modules::names(), [$module]));

    arch("{$module} reaches other modules only through Contracts and Data")
        ->expect("App\\Modules\\{$module}")
        ->not->toUse(array_map(static fn (string $other): string => "App\\Modules\\{$other}", $others))
        ->ignoring(array_merge(...array_map(static fn (string $other): array => [
            "App\\Modules\\{$other}\\Contracts",
            "App\\Modules\\{$other}\\Data",
        ], $others)));
}

it('gives every module a provider, Contracts and Data', function (string $provider): void {
    $directory = dirname((string) new ReflectionClass($provider)->getFileName());
    $module = basename($directory);

    expect($provider)->toBe("App\\Modules\\{$module}\\{$module}ServiceProvider")
        ->and(is_subclass_of($provider, ModuleServiceProvider::class))->toBeTrue()
        ->and($directory.'/Contracts')->toBeDirectory()
        ->and($directory.'/Data')->toBeDirectory();
})->with(Modules::PROVIDERS);

it('registers every module directory', function (): void {
    $directories = array_map(basename(...), glob(dirname(__DIR__, 2).'/app/Modules/*', GLOB_ONLYDIR) ?: []);

    expect($directories)->toEqualCanonicalizing(Modules::names());
});
