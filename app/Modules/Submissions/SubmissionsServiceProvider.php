<?php

declare(strict_types=1);

namespace App\Modules\Submissions;

use App\Enums\Permission;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use App\Modules\Submissions\Actions\DeleteSubmission;
use App\Modules\Submissions\Console\PruneSubmissionsCommand;
use App\Modules\Submissions\Contracts\SubmissionPage;
use App\Modules\Submissions\Models\Submission;
use App\Modules\Submissions\Support\SubmissionPages;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Reader submissions (PLAN › UGC submissions): photos and videos from
 * signed-in readers, with the rights they grant, kept private until the
 * newsroom takes a photo into its media library.
 */
final class SubmissionsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(SubmissionPage::class, SubmissionPages::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));

        if ($this->app->runningInConsole()) {
            $this->commands([PruneSubmissionsCommand::class]);
        }

        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'submissions.menu', route: 'admin.submissions.index', icon: 'camera', active: 'admin.submissions.*', order: 30, permissions: [Permission::SubmissionsManage->value], group: MenuGroup::Community));
        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('submissions:prune', 'submissions:prune', '40 3 * * *', 'submissions.scheduler.group', 'submissions.scheduler.label', 'submissions.scheduler.help'));

        // An erased reader's submissions go with the account; photos already in the media library stay there.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            foreach (Submission::query()->where('reader_id', $event->readerId)->get() as $submission) {
                resolve(DeleteSubmission::class)->handle($submission);
            }
        });
    }
}
