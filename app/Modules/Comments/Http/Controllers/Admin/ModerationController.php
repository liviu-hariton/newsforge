<?php

declare(strict_types=1);

namespace App\Modules\Comments\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Comments\Actions\Moderate;
use App\Modules\Comments\Actions\PostComment;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Content\Contracts\Articles;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Comments → Moderation: what waits, everything else by story or search;
 * approve, remove (with the ground the author will read), restore, feature,
 * reply as the newsroom, close a story's comments, and the reader's flags.
 */
final class ModerationController
{
    public function index(Request $request, Articles $articles): View
    {
        $request->validate(['status' => ['nullable', Rule::in(['pending', 'published', 'removed'])], 'article' => ['nullable', 'integer'], 'q' => ['nullable', 'string', 'max:200']]);
        $status = $request->string('status')->value() ?: 'pending';
        $search = $request->string('q')->trim()->value();
        $comments = Comment::query()->where('status', $status)
            ->when($request->filled('article'), static fn (Builder $q): Builder => $q->where('article_id', $request->integer('article')))
            ->when($search !== '', static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q->where('body', 'ILIKE', '%'.$search.'%')->orWhere('author_name', 'ILIKE', '%'.$search.'%')))
            ->orderBy($status === 'pending' ? 'created_at' : 'id', $status === 'pending' ? 'asc' : 'desc')->paginate(40)->withQueryString();
        $stories = [];

        foreach ($articles->many(array_values(array_unique(array_map(static fn (Comment $c): int => $c->article_id, $comments->items())))) as $story) {
            $stories[$story->id] = $story;
        }

        return view('comments.admin.index', [
            'comments' => $comments,
            'stories' => $stories,
            'status' => $status,
            'search' => $search,
            'article' => $request->filled('article') ? $request->integer('article') : null,
            'closed' => $request->filled('article') && DB::table('comment_threads')->where('article_id', $request->integer('article'))->value('is_closed') === true,
            'pending' => Comment::query()->where('status', 'pending')->count(),
            'categories' => CommentDecision::CATEGORIES,
        ]);
    }

    public function approve(Request $request, Comment $comment, Moderate $moderate): RedirectResponse
    {
        $moderate->approve($comment, $this->user($request)->id);

        return back()->with('status', __('comments.admin.approved'));
    }

    public function remove(Request $request, Comment $comment, Moderate $moderate): RedirectResponse
    {
        $request->validate(['ground' => ['required', Rule::in(['terms', 'illegal'])], 'category' => ['required', Rule::in(CommentDecision::CATEGORIES)], 'explanation' => ['nullable', 'string', 'max:2000']]);
        $moderate->remove($comment, $request->string('ground')->value() === 'illegal' ? 'illegal' : 'terms', $request->string('category')->value(), $request->filled('explanation') ? $request->string('explanation')->value() : null, $this->user($request)->id);

        return back()->with('status', __('comments.admin.removed'));
    }

    public function restore(Request $request, Comment $comment, Moderate $moderate): RedirectResponse
    {
        $moderate->restore($comment, $this->user($request)->id);

        return back()->with('status', __('comments.admin.restored'));
    }

    public function feature(Request $request, Comment $comment, Moderate $moderate): RedirectResponse
    {
        abort_unless($comment->status === 'published', 409);
        $moderate->feature($comment, ! $comment->is_featured, $this->user($request)->id);

        return back()->with('status', __($comment->is_featured ? 'comments.admin.featured' : 'comments.admin.unfeatured'));
    }

    /** The newsroom answers in the thread, under its own name and the newsroom's badge. */
    public function reply(Request $request, Comment $comment): RedirectResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:3000']]);
        $user = $this->user($request);
        Comment::query()->create([
            'article_id' => $comment->article_id,
            'parent_id' => $comment->parent_id ?? $comment->id,
            'user_id' => $user->id,
            'author_name' => $user->name,
            'body' => PostComment::clean($request->string('body')->value()),
            'status' => 'published',
            'published_at' => now(),
        ]);

        return back()->with('status', __('comments.admin.replied'));
    }

    public function thread(Request $request): RedirectResponse
    {
        $request->validate(['article' => ['required', 'integer'], 'closed' => ['required', 'boolean']]);
        DB::table('comment_threads')->upsert([['article_id' => $request->integer('article'), 'is_closed' => $request->boolean('closed'), 'closed_at' => $request->boolean('closed') ? now() : null]], ['article_id'], ['is_closed', 'closed_at']);

        return back()->with('status', __($request->boolean('closed') ? 'comments.admin.closed' : 'comments.admin.opened'));
    }

    /** A reader's flags: always pre-moderated, or not allowed to comment. */
    public function reader(Request $request): RedirectResponse
    {
        $request->validate(['reader' => ['required', 'integer'], 'premoderate' => ['boolean'], 'blocked' => ['boolean'], 'note' => ['nullable', 'string', 'max:500']]);
        DB::table('comment_readers')->upsert([['reader_id' => $request->integer('reader'), 'premoderate' => $request->boolean('premoderate'), 'blocked' => $request->boolean('blocked'), 'note' => $request->filled('note') ? $request->string('note')->value() : null, 'created_at' => now(), 'updated_at' => now()]], ['reader_id'], ['premoderate', 'blocked', 'note', 'updated_at']);
        activity('comments')->causedBy($this->user($request))->withProperties(['reader_id' => $request->integer('reader'), 'premoderate' => $request->boolean('premoderate'), 'blocked' => $request->boolean('blocked')])->log('changed a commenter\'s flags');

        return back()->with('status', __('comments.admin.reader_saved'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
