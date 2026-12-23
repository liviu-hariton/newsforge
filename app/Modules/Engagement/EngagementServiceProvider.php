<?php

declare(strict_types=1);

namespace App\Modules\Engagement;

use App\Enums\Permission;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Engagement\Console\PruneQuestionsCommand;
use App\Modules\Engagement\Contracts\Polls;
use App\Modules\Engagement\Contracts\QuestionPage;
use App\Modules\Engagement\Models\ReaderQuestion;
use App\Modules\Engagement\Support\DatabasePolls;
use App\Modules\Engagement\Support\QuestionPageUrl;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\ScheduledTaskRegistry;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use App\Modules\Platform\Data\ScheduledTaskDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Polls (PLAN › Engagement): single or multiple choice, embedded in stories,
 * one vote per reader account, results after voting or at close. Reader
 * questions (PLAN › Reader questions): what readers want to know, sent to
 * the planning board and answered by stories.
 */
final class EngagementServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(Polls::class, DatabasePolls::class);
        $this->app->scoped(QuestionPage::class, QuestionPageUrl::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'engagement.admin.menu', route: 'admin.polls.index', icon: 'chart-bar', active: 'admin.polls.*', order: 40, permissions: [Permission::PollsManage->value], group: MenuGroup::Community));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'engagement.questions.menu', route: 'admin.questions.index', icon: 'message-question', active: 'admin.questions.*', order: 20, permissions: [Permission::QuestionsManage->value], group: MenuGroup::Community));
        $this->app->make(ScheduledTaskRegistry::class)->add(new ScheduledTaskDefinition('questions:prune', 'questions:prune', '20 3 * * *', 'engagement.questions.scheduler.group', 'engagement.questions.scheduler.label', 'engagement.questions.scheduler.help'));

        if ($this->app->runningInConsole()) {
            $this->commands([PruneQuestionsCommand::class]);
        }

        // An erased reader's votes stay in the counts, without the link to them.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            DB::table('poll_votes')->where('reader_id', $event->readerId)->update(['reader_id' => null]);
            DB::table('poll_voters')->where('reader_id', $event->readerId)->delete();
            // Their questions stay for the newsroom, without who asked.
            ReaderQuestion::query()->where('reader_id', $event->readerId)->update(['reader_id' => null, 'name' => null, 'email' => null]);
        });
    }
}
