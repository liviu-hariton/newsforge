<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Contracts\ReaderPages;
use App\Modules\Audience\Data\ReaderView;
use App\Modules\Audience\Support\ReaderLocale;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Content\Contracts\Authors;
use App\Modules\Content\Data\ArticleQuery;
use App\Modules\Content\Data\ArticleSummary;
use App\Modules\Taxonomy\Contracts\Terms;
use App\Modules\Taxonomy\Data\TermData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** The reading list (the account's first page), what the reader follows, and their history. */
final readonly class ListsController
{
    public const int PER_PAGE = 20;

    public function __construct(private ReaderAccounts $accounts, private ReaderLists $lists, private ReaderPages $pages, private ReaderLocale $locale) {}

    public function saved(Request $request, Articles $articles): Response
    {
        $locale = $this->locale->resolve($request);
        $reader = $this->reader();
        $page = max(1, min(100, $request->integer('page', 1)));
        $total = $this->lists->savedCount($reader->id);

        return $this->page('audience.account.saved', 'saved', $locale, [
            'reader' => $reader,
            'stories' => $articles->many($this->lists->saved($reader->id, self::PER_PAGE, ($page - 1) * self::PER_PAGE)),
            'total' => $total,
            'pageNumber' => $page,
            'pageCount' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    public function following(Request $request, Articles $articles, Authors $authors, Terms $terms): Response
    {
        $locale = $this->locale->resolve($request);
        $reader = $this->reader();
        $follows = $this->lists->follows($reader->id);
        $categories = [];

        foreach ($follows['category'] as $id) {
            $categories = [...$categories, ...$terms->categoryWithDescendants($id)];
        }

        $chips = [
            ...array_map(static fn (array $a): array => ['type' => 'author', 'id' => $a['id'], 'name' => $a['name'], 'url' => $a['url']], $authors->many($follows['author'], $locale)),
            ...array_map(static fn (TermData $t): array => ['type' => 'topic', 'id' => $t->id, 'name' => $t->name, 'url' => $t->url], $terms->many(Terms::TOPIC, $follows['topic'], $locale)),
            ...array_map(static fn (TermData $t): array => ['type' => 'category', 'id' => $t->id, 'name' => $t->name, 'url' => $t->url], $terms->many(Terms::CATEGORY, $follows['category'], $locale)),
            ...array_map(static fn (TermData $t): array => ['type' => 'tag', 'id' => $t->id, 'name' => $t->name, 'url' => $t->url], $terms->many(Terms::TAG, $follows['tag'], $locale)),
        ];
        $any = ['category' => array_values(array_unique($categories)), 'tag' => $follows['tag'], 'topic' => $follows['topic'], 'author' => $follows['author']];

        return $this->page('audience.account.following', 'following', $locale, [
            'reader' => $reader,
            'chips' => $chips,
            'stories' => $chips === [] ? [] : $articles->query(new ArticleQuery(locale: $locale, limit: 30, anyOf: $any)),
        ]);
    }

    public function history(Request $request, Articles $articles): Response
    {
        $locale = $this->locale->resolve($request);
        $reader = $this->reader();

        return $this->page('audience.account.history', 'history', $locale, [
            'reader' => $reader,
            'stories' => $reader->historyEnabled ? $articles->many($this->lists->history($reader->id)) : [],
        ]);
    }

    public function clearHistory(Request $request): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $this->lists->clearHistory($this->reader()->id);

        return redirect()->to($this->pages->url('history', $locale))->with('reader_status', __('audience.history.cleared'));
    }

    /** Adds a story to the reading list, or takes it off. */
    public function toggleSaved(Request $request, Articles $articles): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['article_id' => ['required', 'integer', 'min:1'], 'saved' => ['required', 'boolean']]);
        $reader = $this->reader();
        $id = $request->integer('article_id');
        abort_unless($articles->find($id) instanceof ArticleSummary, 404);

        $request->boolean('saved') ? $this->lists->save($reader->id, $id) : $this->lists->unsave($reader->id, $id);

        return $this->back($request, $locale, 'saved', $request->boolean('saved') ? __('audience.saved_story') : __('audience.unsaved_story'));
    }

    /** Follows an author, topic, tag or section, or stops. */
    public function toggleFollow(Request $request, Authors $authors, Terms $terms): RedirectResponse
    {
        $locale = $this->locale->resolve($request);
        $request->validate(['type' => ['required', Rule::in(ReaderLists::FOLLOWABLE)], 'id' => ['required', 'integer', 'min:1'], 'following' => ['required', 'boolean']]);
        $reader = $this->reader();
        $type = $request->string('type')->value();
        $id = $request->integer('id');
        $exists = $type === 'author' ? $authors->many([$id], $locale) !== [] : $terms->find($type, $id, $locale) instanceof TermData;
        abort_unless($exists, 404);

        $request->boolean('following') ? $this->lists->follow($reader->id, $type, $id) : $this->lists->unfollow($reader->id, $type, $id);

        return $this->back($request, $locale, 'following', $request->boolean('following') ? __('audience.followed') : __('audience.unfollowed'));
    }

    /** Back to the page the button was on, when it is on this site; else the list. */
    private function back(Request $request, string $locale, string $list, string $status): RedirectResponse
    {
        $previous = url()->previous();
        $target = str_starts_with($previous, rtrim(url('/'), '/').'/') || $previous === url('/') ? $previous : $this->pages->url($list, $locale);

        return redirect()->to($target)->with('reader_status', $status);
    }

    private function reader(): ReaderView
    {
        $reader = $this->accounts->current();
        abort_unless($reader instanceof ReaderView, 403);

        return $reader;
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, string $section, string $locale, array $data = []): Response
    {
        return response()->view($view, ['locale' => $locale, 'pages' => $this->pages, 'section' => $section, 'title' => __('audience.nav.'.$section), ...$data])->header('Cache-Control', 'no-store');
    }
}
