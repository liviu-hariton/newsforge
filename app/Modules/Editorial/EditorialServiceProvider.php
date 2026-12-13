<?php

declare(strict_types=1);

namespace App\Modules\Editorial;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\EditLock;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\Content\Contracts\PublishGate;
use App\Modules\Content\Data\StoryContentChanged;
use App\Modules\Editorial\Console\ReleaseLocksCommand;
use App\Modules\Editorial\Contracts\Desks;
use App\Modules\Editorial\Dashboard\EditorialDashboard;
use App\Modules\Editorial\Data\StoryMoved;
use App\Modules\Editorial\Library\EloquentDesks;
use App\Modules\Editorial\Listeners\NotifyWorkflow;
use App\Modules\Editorial\Listeners\WithdrawSignoffsOnEdit;
use App\Modules\Editorial\Panels\WorkflowPanel;
use App\Modules\Editorial\Support\Locks;
use App\Modules\Editorial\Support\WorkflowGate;
use App\Modules\Editorial\Support\Workflows;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\DashboardPanel;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Platform\Data\SettingsSection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Desks, configurable stages, sign-off and editorial notes (PLAN ›
 * Editorial workflow); locks, presence and embargoes join them.
 */
final class EditorialServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(PublishGate::class, WorkflowGate::class);
        $this->app->bind(EditLock::class, Locks::class);
        $this->app->bind(Desks::class, EloquentDesks::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addPanel('editorial.waiting', fn (User $user): ?DashboardPanel => $this->app->make(EditorialDashboard::class)->waiting($user), 10);

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(EditorPanels::class)->add(WorkflowPanel::class);
        Event::listen(StoryContentChanged::class, WithdrawSignoffsOnEdit::class);
        Event::listen(StoryMoved::class, NotifyWorkflow::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ReleaseLocksCommand::class]);
        }

        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('editorial:release-locks', 'editorial:release-locks', '* * * * *', 'editorial.scheduler.group', 'editorial.scheduler.locks.label', 'editorial.scheduler.locks.help'));

        // Presence on a story: whoever may work on it; the members list carries ids and names only.
        Broadcast::channel('story.{id}', static function (User $user, int|string $id): array|false {
            $workflows = resolve(Workflows::class);

            return $workflows->canWork($user, $workflows->state((int) $id, $user)) ? ['id' => $user->id, 'name' => $user->name] : false;
        });
        $this->app->make(SettingsSections::class)->add(new SettingsSection('editorial.desks.title', 'editorial.desks.section_text', 'admin.editorial.desks.index', 'users', Permission::DesksManage->value, 20));
    }
}
