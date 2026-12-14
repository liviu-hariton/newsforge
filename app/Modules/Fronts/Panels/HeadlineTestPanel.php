<?php

declare(strict_types=1);

namespace App\Modules\Fronts\Panels;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\ArticleStatus;
use App\Modules\Content\Data\StoryData;
use App\Modules\Fronts\Models\HeadlineTest;
use App\Modules\Fronts\Support\HeadlineStats;
use Illuminate\Contracts\View\View;

/** A headline test for a published story, in the story editor (fronts.manage). */
final readonly class HeadlineTestPanel implements EditorPanel
{
    public function __construct(private Stories $stories) {}

    public function header(int $articleId, User $user): ?View
    {
        return null;
    }

    public function panel(int $articleId, User $user): ?View
    {
        if (! $this->available($articleId, $user)) {
            return null;
        }

        $running = HeadlineTest::query()->where('article_id', $articleId)->whereNull('ended_at')->first();
        $last = $running instanceof HeadlineTest ? null : HeadlineTest::query()->where('article_id', $articleId)->latest('ended_at')->first();

        return view('fronts.headline-test.panel', [
            'articleId' => $articleId,
            'running' => $running,
            'last' => $last,
            'confidence' => $running instanceof HeadlineTest ? HeadlineStats::confidence($running->views_a, $running->clicks_a, $running->views_b, $running->clicks_b) : null,
        ]);
    }

    public function forms(int $articleId, User $user): ?View
    {
        if (! $this->available($articleId, $user)) {
            return null;
        }

        return view('fronts.headline-test.forms', ['articleId' => $articleId, 'running' => HeadlineTest::query()->where('article_id', $articleId)->whereNull('ended_at')->first()]);
    }

    private function available(int $articleId, User $user): bool
    {
        $story = $this->stories->find($articleId);

        return $user->can(Permission::FrontsManage->value) && $story instanceof StoryData && $story->status === ArticleStatus::Published && $this->stories->canEdit($user, $articleId);
    }
}
