<?php

declare(strict_types=1);

namespace App\Modules\Transcripts;

use App\Enums\Permission;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\CredentialField;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Transcripts\Console\PruneTranscriptAudioCommand;
use App\Modules\Transcripts\Drivers\DemoTranscriber;
use App\Modules\Transcripts\Drivers\LaravelAiTranscriber;
use Override;

/**
 * Interview transcripts (PLAN › AI › Transcription): a reporter's recording, turned into searchable text by the
 * newsroom's Transcription integration. The recording stays private and goes after 30 days; the text stays.
 */
final class TranscriptsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([PruneTranscriptAudioCommand::class]);
        }

        $drivers = $this->app->make(Drivers::class);
        $drivers->register(new DriverDefinition(DriverFamily::Transcription, DemoTranscriber::KEY, 'Demo', DemoTranscriber::class, demo: true));

        foreach (LaravelAiTranscriber::PROVIDERS as $key => $name) {
            $drivers->register(new DriverDefinition(DriverFamily::Transcription, $key, $name, LaravelAiTranscriber::class, [
                CredentialField::secret('api_key', 'transcripts.integration.api_key'),
                CredentialField::text('model', 'transcripts.integration.model', required: false, help: 'transcripts.integration.model_help'),
            ]));
        }

        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'transcripts.menu', route: 'admin.transcripts.index', icon: 'microphone', active: 'admin.transcripts.*', order: 70, permissions: [Permission::TranscriptsUse->value], group: MenuGroup::Newsroom));
        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('transcripts:prune', 'transcripts:prune', '50 3 * * *', 'transcripts.scheduler.group', 'transcripts.scheduler.label', 'transcripts.scheduler.help'));
    }
}
