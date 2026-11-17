<?php

declare(strict_types=1);

namespace App\Modules\Comments\Panels;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Comments\Models\Comment;
use App\Modules\Content\Contracts\EditorPanel;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

/** Comments in the story editor: how many, how many wait, open or closed. */
final readonly class CommentsPanel implements EditorPanel
{
    public function header(int $articleId, User $user): ?View
    {
        return null;
    }

    public function panel(int $articleId, User $user): ?View
    {
        if (! $user->can(Permission::CommentsModerate->value)) {
            return null;
        }

        return view('comments.panel', [
            'articleId' => $articleId,
            'published' => Comment::query()->where('article_id', $articleId)->where('status', 'published')->count(),
            'pending' => Comment::query()->where('article_id', $articleId)->where('status', 'pending')->count(),
            'closed' => DB::table('comment_threads')->where('article_id', $articleId)->value('is_closed') === true,
        ]);
    }

    public function forms(int $articleId, User $user): ?View
    {
        return $user->can(Permission::CommentsModerate->value) ? view('comments.panel-forms', ['articleId' => $articleId, 'closed' => DB::table('comment_threads')->where('article_id', $articleId)->value('is_closed') === true]) : null;
    }
}
