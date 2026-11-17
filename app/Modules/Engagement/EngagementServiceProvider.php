<?php

declare(strict_types=1);

namespace App\Modules\Engagement;

use App\Enums\Permission;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Engagement\Contracts\Polls;
use App\Modules\Engagement\Support\DatabasePolls;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Data\MenuItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Polls (PLAN › Engagement): single or multiple choice, embedded in stories,
 * one vote per reader account, results after voting or at close.
 */
final class EngagementServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(Polls::class, DatabasePolls::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'engagement.admin.menu', route: 'admin.polls.index', icon: 'chart-bar', active: 'admin.polls.*', order: 62, permissions: [Permission::PollsManage->value]));

        // An erased reader's votes stay in the counts, without the link to them.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            DB::table('poll_votes')->where('reader_id', $event->readerId)->update(['reader_id' => null]);
            DB::table('poll_voters')->where('reader_id', $event->readerId)->delete();
        });
    }
}
