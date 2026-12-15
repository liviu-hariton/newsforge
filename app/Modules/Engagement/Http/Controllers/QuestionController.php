<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Http\Controllers;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Content\Contracts\Articles;
use App\Modules\Engagement\Actions\AskQuestion;
use App\Modules\Engagement\Settings\QuestionSettings;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The public question page, and the short form at the end of stories (it
 * posts here too). A question is data for the newsroom, never published.
 */
final readonly class QuestionController
{
    public function show(QuestionSettings $settings): View
    {
        abort_unless($settings->enabled, 404);

        return view('public.questions', ['sent' => session('question_sent') === true]);
    }

    public function store(Request $request, AskQuestion $ask, Articles $articles, Editions $editions, QuestionSettings $settings, ReaderAccounts $readers): RedirectResponse
    {
        abort_unless($settings->enabled, 404);

        $request->validateWithBag('question', [
            'question' => ['required', 'string', 'min:10', 'max:1000'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'required_if_accepted:notify', 'email', 'max:190'],
            'article_id' => ['nullable', 'integer', 'min:1'],
        ], [], ['question' => __('engagement.questions.public.question')]);

        // A filled honeypot is a bot: it is thanked, and nothing is kept.
        if (! $request->filled('website')) {
            $story = $request->filled('article_id') ? $articles->find($request->integer('article_id')) : null;
            $ask->handle(
                question: $request->string('question')->trim()->value(),
                name: $request->filled('name') ? $request->string('name')->trim()->value() : null,
                email: $request->boolean('notify') && $request->filled('email') ? $request->string('email')->trim()->lower()->value() : null,
                locale: $story->locale ?? $editions->current(),
                articleId: $story?->id,
                readerId: $readers->enabled() ? $readers->current()?->id : null,
            );
        }

        return back()->with('question_sent', true)->withFragment($request->filled('article_id') ? 'ask' : '');
    }
}
