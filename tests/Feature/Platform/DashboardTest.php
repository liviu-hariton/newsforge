<?php

declare(strict_types=1);

use App\Enums\SystemRole;
use App\Models\User;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Data\DashboardAlert;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\DashboardTile;
use App\Modules\Platform\Scheduler\Heartbeat;

it('shows each person the figures, alerts and panels their permissions allow', function (): void {
    resolve(Heartbeat::class)->beat();
    $dashboard = resolve(Dashboard::class);
    $dashboard->addTile('test-owner', static fn (User $user): ?DashboardTile => $user->hasRole(SystemRole::Owner->value) ? new DashboardTile('Only owners', '42', 'up from 40', DashboardTile::SUCCESS, [1, 2, 3], 'Last 3 days') : null, 1);
    $dashboard->addAlerts('test-alerts', static fn (User $user): array => [new DashboardAlert(DashboardAlert::INFO, 'An info line'), new DashboardAlert(DashboardAlert::DANGER, 'A danger line', 'Why it matters', '/admin', 'Act')]);
    $dashboard->addPanel('test-panel', static fn (User $user): DashboardPanel => new DashboardPanel('A side panel', 'platform.dashboard.alert', ['alert' => new DashboardAlert(DashboardAlert::INFO, 'Inside the panel')], DashboardPanel::SIDE));

    $this->actingAs(adminUser())->get(route('admin.dashboard'))->assertOk()
        ->assertSee('Only owners')->assertSee('42')->assertSee('Last 3 days: 1, 2, 3')
        ->assertSeeInOrder(['A danger line', 'An info line'])
        ->assertSee('A side panel')->assertSee('Inside the panel');

    $this->actingAs(adminUser(SystemRole::Reporter))->get(route('admin.dashboard'))->assertOk()
        ->assertDontSee('Only owners')->assertSee('A danger line');
});

it('leaves out a figure that fails, and keeps the rest', function (): void {
    $dashboard = resolve(Dashboard::class);
    $dashboard->addTile('test-broken', static fn (User $user): DashboardTile => throw new RuntimeException('broken'), 1);
    $dashboard->addTile('test-fine', static fn (User $user): DashboardTile => new DashboardTile('Still here', '7'), 2);

    $this->actingAs(adminUser())->get(route('admin.dashboard'))->assertOk()->assertSee('Still here');
});

it('draws the bars against the largest value, and a zero as a sliver', function (): void {
    expect(new DashboardTile('x', '0', series: [0, 5, 10])->bars())->toBe([4, 50, 100])
        ->and(new DashboardTile('x', '0', series: [0, 0])->bars())->toBe([4, 4]);
});
