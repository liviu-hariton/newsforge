<?php

declare(strict_types=1);

use App\Modules\Platform\Install\InstallState;
use Illuminate\Support\Facades\DB;

it('keeps tests out of the checkout’s storage folder', function (): void {
    // A request on the installed test newsroom writes storage/app/installed.
    $this->get('/admin/login')->assertOk();

    expect(storage_path())->not->toStartWith(base_path('storage'))
        ->and(resolve(InstallState::class)->markerPath())->toBeFile()->toStartWith(storage_path());
});

it('runs against the test database even when the shell exports another', function (): void {
    // phpunit.xml forces its values: an exported DB_DATABASE would otherwise
    // let RefreshDatabase wipe the database the developer works in.
    expect(app()->environment())->toBe('testing')
        ->and(DB::getDatabaseName())->toStartWith('newsforge_test')
        ->and(config('session.driver'))->toBe('array');
});
