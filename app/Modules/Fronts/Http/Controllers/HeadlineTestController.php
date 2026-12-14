<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Http\Controllers;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\StoryData;
use App\Modules\Fronts\Models\HeadlineTest;
use App\Support\Romanian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Starts a headline test from the story editor, and ends it keeping headline A or B. */
final readonly class HeadlineTestController
{
    public function __construct(private Stories $stories) {}

    public function start(Request $request, int $article): RedirectResponse
    {
        $story = $this->stories->find($article);
        abort_unless($story instanceof StoryData && $story->status === ArticleStatus::Published, 404);
        // Arranging the fronts is not enough: a test may end up changing the story's headline.
        $user = $request->user();
        abort_unless($user instanceof User && $this->stories->canEdit($user, $story->id), 403);

        $request->validateWithBag('headlineTest', [
            'headline_b' => ['required', 'string', 'max:300', Rule::notIn([$story->headline])],
        ]);

        HeadlineTest::query()->firstOrCreate(['article_id' => $story->id, 'ended_at' => null], [
            'headline_a' => $story->headline,
            'headline_b' => Romanian::commas(trim($request->string('headline_b')->toString())),
            'started_by' => $user->id,
        ]);
        activity('fronts')->causedBy($user)->withProperties(['article_id' => $story->id])->log('started a headline test');

        return to_route('admin.content.articles.edit', $story->id)->with('status', __('fronts.headline_test.started'));
    }

    public function end(Request $request, HeadlineTest $test): RedirectResponse
    {
        abort_if($test->ended_at !== null, 404);
        $request->validate(['keep' => ['required', Rule::in(['a', 'b'])]]);
        $keep = $request->string('keep')->toString();
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($keep === 'b') {
            $story = $this->stories->find($test->article_id);
            abort_unless($story instanceof StoryData && $story->status === ArticleStatus::Published && $this->stories->canEdit($user, $story->id), 403);
            $this->stories->retitle($test->article_id, $test->headline_b, $user->id, (string) __('fronts.headline_test.revision'));
        }

        $test->update(['ended_at' => now(), 'kept' => $keep]);
        activity('fronts')->causedBy($user)->withProperties(['article_id' => $test->article_id, 'kept' => $keep])->log('ended a headline test');

        return to_route('admin.content.articles.edit', $test->article_id)->with('status', __($keep === 'b' ? 'fronts.headline_test.kept_b' : 'fronts.headline_test.kept_a'));
    }
}
