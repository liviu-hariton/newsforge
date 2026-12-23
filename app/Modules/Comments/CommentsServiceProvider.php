<?php

declare(strict_types=1);

namespace App\Modules\Comments;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Audience\Data\ReaderDeleted;
use App\Modules\Comments\Contracts\CommentImport;
use App\Modules\Comments\Contracts\CommentThreads;
use App\Modules\Comments\Dashboard\CommentsDashboard;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Panels\CommentsPanel;
use App\Modules\Comments\Support\ImportedComments;
use App\Modules\Comments\Support\Threads;
use App\Modules\Content\Contracts\EditorPanels;
use App\Modules\ModuleServiceProvider;
use App\Modules\Platform\Contracts\AdminMenu;
use App\Modules\Platform\Contracts\Dashboard;
use App\Modules\Platform\Data\DashboardTile;
use App\Modules\Platform\Data\MenuGroup;
use App\Modules\Platform\Data\MenuItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Comments (PLAN › Community and DSA): moderation after Coral, notice and
 * action for everyone (Art. 16), statements of reasons (Art. 17), the yearly
 * transparency report (Art. 24).
 */
final class CommentsServiceProvider extends ModuleServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->scoped(CommentThreads::class, Threads::class);
        $this->app->bind(CommentImport::class, ImportedComments::class);
    }

    #[Override]
    public function boot(): void
    {
        parent::boot();

        // The dashboard: what this module shows the people allowed to see it.
        $dashboard = $this->app->make(Dashboard::class);
        $dashboard->addTile('comments.moderation', fn (User $user): ?DashboardTile => $this->app->make(CommentsDashboard::class)->moderation($user), 40);
        $dashboard->addAlerts('comments.reports', fn (User $user): array => $this->app->make(CommentsDashboard::class)->alerts($user));

        $this->loadRoutesFrom($this->path('Routes/public.php'));
        $this->loadRoutesFrom($this->path('Routes/admin.php'));
        $this->app->make(EditorPanels::class)->add(CommentsPanel::class);
        $this->app->make(AdminMenu::class)->add(new MenuItem(label: 'comments.admin.menu', route: 'admin.comments.index', icon: 'message-circle', active: 'admin.comments.*', order: 10, permissions: [Permission::CommentsModerate->value], group: MenuGroup::Community));

        // An erased reader's comments go: their words, their reactions; a note stays where others replied.
        Event::listen(ReaderDeleted::class, static function (ReaderDeleted $event): void {
            Comment::query()->where('reader_id', $event->readerId)->update(['status' => 'deleted', 'body' => '', 'author_name' => '', 'reader_id' => null, 'is_featured' => false]);
            DB::table('comment_reactions')->where('reader_id', $event->readerId)->delete();
            DB::table('comment_readers')->where('reader_id', $event->readerId)->delete();
        });
    }
}
