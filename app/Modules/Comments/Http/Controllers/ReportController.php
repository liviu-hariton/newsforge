<?php

declare(strict_types=1);

namespace App\Modules\Comments\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Models\CommentDecision;
use App\Modules\Comments\Models\CommentReport;
use App\Modules\Comments\Notifications\ReportNotice;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

/** Reporting a comment (DSA Art. 16): anyone, signed in or not; a receipt by e-mail. */
final readonly class ReportController
{
    public function show(Comment $comment, ReaderAccounts $readers, Articles $articles): Response
    {
        abort_unless($comment->status === 'published' && ! $comment->isStaff(), 404);

        return response()->view('comments.report', [
            'comment' => $comment,
            'story' => $articles->find($comment->article_id),
            'reader' => request()->hasSession() ? $readers->current() : null,
            'categories' => CommentDecision::CATEGORIES,
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Comment $comment, ReaderAccounts $readers, Articles $articles): RedirectResponse
    {
        abort_unless($comment->status === 'published' && ! $comment->isStaff(), 404);
        $reader = $readers->current();
        $request->validate([
            'category' => ['required', Rule::in(CommentDecision::CATEGORIES)],
            'explanation' => ['required', 'string', 'min:10', 'max:3000'],
            'name' => [$reader instanceof ReaderView ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => [$reader instanceof ReaderView ? 'nullable' : 'required', 'email:rfc', 'max:190'],
            'good_faith' => ['accepted'],
        ], [], ['explanation' => mb_strtolower((string) __('comments.report_form.explanation')), 'good_faith' => mb_strtolower((string) __('comments.report_form.good_faith_short'))]);

        if ($request->filled('website')) {
            return redirect()->to($this->storyUrl($articles, $comment->article_id).'#comments');
        }

        $report = CommentReport::query()->create([
            'comment_id' => $comment->id,
            'reader_id' => $reader?->id,
            'name' => $reader->name ?? $request->string('name')->trim()->value(),
            'email' => $reader->email ?? $request->string('email')->trim()->lower()->value(),
            'category' => $request->string('category')->value(),
            'explanation' => $request->string('explanation')->trim()->value(),
            'claims_illegal' => $request->string('category')->value() === 'illegal',
            'locale' => app()->getLocale(),
        ]);
        Notification::route('mail', $report->email)->notify(new ReportNotice('received', $report->id, $report->locale));

        return redirect()->to($this->storyUrl($articles, $comment->article_id).'#comments')->with('comment_status', __('comments.report_form.thanks', ['reference' => $report->id]));
    }

    private function storyUrl(Articles $articles, int $articleId): string
    {
        $story = $articles->find($articleId);

        return $story instanceof ArticleSummary ? $story->url : url('/');
    }
}
