<?php

declare(strict_types=1);

namespace App\Modules\Wire;

use App\Enums\Permission;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use App\Modules\Wire\Console\PollWireCommand;
use App\Modules\Wire\Console\PruneWireCommand;
use App\Modules\Wire\Panels\WirePanel;
use Override;

/**
 * Wire and feed ingest (PLAN › Wire and feed ingest): RSS/Atom, ninjs and
 * NewsML-G2 feeds read on a schedule into a queue the newsroom rewrites
 * from. Wire copy is plain text: never rendered as markup, never sent to an
 * AI provider as instructions.
 */
final class WireServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([PollWireCommand::class, PruneWireCommand::class]);
        }

        $this->app->make(EditorPanels::class)->add(WirePanel::class);
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'wire.menu', route: 'admin.wire.index', icon: 'rss', active: 'admin.wire.index', order: 30, permissions: [Permission::WireView->value], group: MenuGroup::Newsroom));
        $this->app->make(SettingsSections::class)->add(new SettingsSection('wire.sources.title', 'wire.sources.section_text', 'admin.wire.sources.index', 'rss', Permission::WireManage->value, 45));

        $tasks = $this->app->make(ScheduledTaskRegistry::class);
        $tasks->add(new ScheduledTaskDefinition('wire:poll', 'wire:poll', '*/5 * * * *', 'wire.scheduler.group', 'wire.scheduler.poll.label', 'wire.scheduler.poll.help'));
        $tasks->add(new ScheduledTaskDefinition('wire:prune', 'wire:prune', '20 4 * * *', 'wire.scheduler.group', 'wire.scheduler.prune.label', 'wire.scheduler.prune.help'));
    }
}
