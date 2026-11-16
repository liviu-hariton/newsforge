<?php

declare(strict_types=1);

use App\Modules\ModuleServiceProvider;

arch('code is strictly typed')
    ->expect(['App', 'Database'])
    ->toUseStrictTypes();

arch('module classes are final')
    ->expect('App\Modules')
    ->classes()
    ->toBeFinal()
    ->ignoring(ModuleServiceProvider::class);

arch('contracts are interfaces')
    ->expect('App\Modules\*\Contracts')
    ->toBeInterfaces();

arch('env() is read only in config files')
    ->expect('env')
    ->not->toBeUsedIn(['App', 'Database', 'Tests']);

arch('no debugging leftovers')
    ->preset()
    ->php();

arch('no insecure functions')
    ->preset()
    ->security();
