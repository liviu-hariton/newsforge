<?php

declare(strict_types=1);

namespace App\Modules\Import;

use App\Enums\Permission;
use App\Modules\Import\Console\ImportWordpressCommand;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\SettingsSections;
use App\Modules\Platform\Data\SettingsSection;
use Override;

/**
 * The WordPress importer (and, later, generic CSV/JSON imports).
 */
final class ImportServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([ImportWordpressCommand::class]);
        }

        $this->app->make(SettingsSections::class)->add(new SettingsSection('import.admin.title', 'import.admin.section_text', 'admin.import.index', 'upload', Permission::ImportRun->value, 95));
    }
}
