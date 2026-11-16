<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('runs on PostgreSQL 16 or newer', function (): void {
    expect(DB::connection()->getDriverName())->toBe('pgsql')
        ->and((int) DB::scalar('SHOW server_version_num'))->toBeGreaterThanOrEqual(160000);
});

it('has the PostgreSQL extensions the modules rely on', function (): void {
    $installed = collect(DB::select('SELECT extname FROM pg_extension'))->pluck('extname');

    expect($installed)->toContain('citext', 'unaccent', 'pg_trgm', 'ltree');
});
