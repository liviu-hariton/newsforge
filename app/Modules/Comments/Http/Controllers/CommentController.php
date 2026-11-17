<?php

declare(strict_types=1);

namespace App\Modules\Comments\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Comments\Actions\PostComment;
use App\Modules\Comments\Data\CommentRefused;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Comments\Settings\CommentSettings;
use App\Modules\Comments\Support\Rules;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Membership\Contracts\Memberships;
use App\Modules\Membership\Data\MembershipView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** A reader's comments: write, reply, edit within the window, delete, react. */
final readonly class CommentController
{
    public function __construct(private ReaderAccounts $readers, private CommentSettings $settings) {}

    public function store(Request $request, Articles $articles, Memberships $memberships, PostComment $post): RedirectResponse
    {
        $reader = $this->reader();
        $article = $articles->find((int) $request->route('article'));
        abort_unless($article instanceof ArticleSummary && $this->settings->enabled, 404);
        $request->validate(['body' => ['required', 'string', 'max:'.($this->settings->max_length * 2)], 'parent_id' => ['nullable', 'integer']]);

        if ($this->settings->who === 'members' && ! $memberships->activeFor($reader->id) instanceof MembershipView) {
            return $this->back($article, ['body' => __('comments.refused.members_only')]);
        }

        try {
            $comment = $post->handle($article->id, $reader->id, $reader->name, $request->string('body')->value(), $request->filled('parent_id') ? $request->integer('parent_id') : null);
        } catch (CommentRefused $refused) {
            return $this->back($article, ['body' => __('comments.refused.'.$refused->reason, ['max' => $this->settings->max_length])], $request->string('body')->value());
        }

        return redirect()->to($article->url.'#'.($comment->status === 'published' ? 'comment-'.$comment->id : 'comments'))
            ->with('comment_status', $comment->status === 'published' ? __('comments.published') : __('comments.held'));
    }

    public function update(Request $request, Comment $comment, Articles $articles, Rules $rules): RedirectResponse
    {
        $reader = $this->reader();
        abort_unless($comment->reader_id === $reader->id && $comment->status === 'published' && $comment->created_at->addMinutes($this->settings->edit_minutes)->isFuture(), 403);
        $request->validate(['body' => ['required', 'string', 'max:'.$this->settings->max_length]]);
        $body = PostComment::clean($request->string('body')->value());
        [$outcome, $why] = $rules->judge($reader->id, $body);
        $article = $articles->find($comment->article_id);

        if ($outcome === Rules::REFUSE || $body === '') {
            return $article instanceof ArticleSummary ? $this->back($article, ['body' => __('comments.refused.'.($why ?? 'empty'), ['max' => $this->settings->max_length])]) : back();
        }

        // An edit that now needs a moderator, for any reason, waits like a new comment and is logged the same way.
        $held = $outcome === Rules::HOLD;
        $comment->update(['body' => $body, 'edited_at' => now(), ...($held ? ['status' => 'pending', 'held_for' => $why, 'is_featured' => false] : [])]);

        if ($held) {
            CommentDecision::query()->create(['comment_id' => $comment->id, 'reader_id' => $reader->id, 'action' => 'held', 'category' => $why, 'automated' => true, 'created_at' => now()]);
        }

        return redirect()->to(($article instanceof ArticleSummary ? $article->url : url('/')).'#comment-'.$comment->id)->with('comment_status', __('comments.edited'));
    }

    /** The author takes their comment down: its words go, a note stays if it has replies. */
    public function destroy(Comment $comment, Articles $articles): RedirectResponse
    {
        $reader = $this->reader();
        abort_unless($comment->reader_id === $reader->id && in_array($comment->status, ['published', 'pending'], true), 403);
        $comment->update(['status' => 'deleted', 'body' => '', 'is_featured' => false]);
        $article = $articles->find($comment->article_id);

        return redirect()->to(($article instanceof ArticleSummary ? $article->url : url('/')).'#comments')->with('comment_status', __('comments.deleted'));
    }

    public function react(Request $request, Comment $comment): RedirectResponse
    {
        $reader = $this->reader();
        $request->validate(['kind' => ['required', Rule::in(['useful', 'informative'])]]);
        abort_unless($comment->status === 'published' && $comment->reader_id !== $reader->id, 403);
        $key = ['comment_id' => $comment->id, 'reader_id' => $reader->id, 'kind' => $request->string('kind')->value()];

        DB::table('comment_reactions')->where($key)->exists() ? DB::table('comment_reactions')->where($key)->delete() : DB::table('comment_reactions')->insertOrIgnore($key);

        return back(fallback: url('/'))->withFragment('comment-'.$comment->id);
    }

    /** @param array<string, string> $errors */
    private function back(ArticleSummary $article, array $errors, ?string $body = null): RedirectResponse
    {
        return redirect()->to($article->url.'#comment-form')->withErrors($errors, 'comments')->withInput($body !== null ? ['body' => $body] : []);
    }

    private function reader(): ReaderView
    {
        $reader = $this->readers->current();
        abort_unless($reader instanceof ReaderView, 403);

        return $reader;
    }
}
