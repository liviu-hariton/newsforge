<?php

declare(strict_types=1);

namespace App\Modules\Live\Http\Controllers;

use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Live\Contracts\LiveCoverage;
use App\Modules\Live\Data\LiveData;
use App\Modules\Membership\Contracts\AccessPolicy;
use App\Modules\Membership\Data\ArticleAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * New posts for an open live page (every 20 s, or when Reverb says there is
 * one), and older ones for "load older". Only for a live story the reader
 * may read in full: the same access decision as the page.
 */
final class UpdatesController
{
    public function __invoke(Request $request, Articles $articles, LiveCoverage $live, AccessPolicy $access, int $story): JsonResponse
    {
        $article = $articles->find($story);
        abort_unless($article instanceof ArticleSummary, 404);
        abort_unless($access->decide($request, new ArticleAccess($article->id, $article->isPremium, $article->categoryId, $article->genre->value, $article->locale))->full, 403);
        app()->setLocale($article->locale);

        if ($request->filled('before')) {
            $page = $live->for($story, $request->input('order') !== 'oldest', 20, $request->integer('before'));
            abort_unless($page instanceof LiveData, 404);

            return response()->json([
                'html' => view('live.posts', ['posts' => $page->posts, 'url' => $article->url])->render(),
                'last' => $page->posts === [] ? null : $page->posts[count($page->posts) - 1]->id,
                'older' => $page->older,
            ]);
        }

        $posts = $live->since($story, $request->integer('after'));

        return response()->json([
            'html' => view('live.posts', ['posts' => $posts, 'url' => $article->url])->render(),
            'count' => count($posts),
            'last' => $posts[0]->id ?? null,
        ])->header('Cache-Control', 'public, max-age=10');
    }
}
