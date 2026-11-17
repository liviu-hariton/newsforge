<?php

declare(strict_types=1);

namespace App\Modules\Editorial;

use App\Enums\Permission;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\Content\Contracts\PublishGate;
use App\Modules\Editorial\Panels\WorkflowPanel;
use App\Modules\Editorial\Support\WorkflowGate;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\SettingsSection;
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
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(EditorPanels::class)->add(WorkflowPanel::class);
        $this->app->make(SettingsSections::class)->add(new SettingsSection('editorial.desks.title', 'editorial.desks.section_text', 'admin.editorial.desks.index', 'users', Permission::DesksManage->value, 20));
    }
}
