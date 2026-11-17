<?php

declare(strict_types=1);

namespace App\Modules\Comments\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Comments\Models\Comment;
use App\Modules\Comments\Settings\CommentSettings;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** My account → Comments: what the reader wrote, where, its state, and the decisions on it. */
final readonly class AccountController
{
    public function show(Request $request, ReaderAccounts $readers, ReaderPages $pages, Editions $editions, Articles $articles, CommentSettings $settings): Response|RedirectResponse
    {
        $edition = $request->route('edition');
        $locale = is_string($edition) && $editions->isEnabled($edition) ? $edition : $editions->default();
        app()->setLocale($locale);
        $reader = $readers->current();

        if (! $reader instanceof ReaderView) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->to($pages->url('login', $locale));
        }

        $comments = Comment::query()->where('reader_id', $reader->id)->where('status', '!=', 'deleted')->with('decisions')->latest()->limit(100)->get();
        $stories = [];

        foreach ($articles->many(array_values(array_unique($comments->map(static fn (Comment $c): int => $c->article_id)->all()))) as $story) {
            $stories[$story->id] = $story;
        }

        return response()->view('comments.account', [
            'locale' => $locale,
            'pages' => $pages,
            'reader' => $reader,
            'section' => 'comments',
            'title' => __('comments.account.title'),
            'comments' => $comments,
            'stories' => $stories,
            'editMinutes' => $settings->edit_minutes,
        ])->header('Cache-Control', 'no-store');
    }
}
