<?php

declare(strict_types=1);

namespace App\Modules\Live\Panels;

use App\Models\User;
use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Live\Models\Coverage;
use App\Modules\Live\Support\LiveRules;
use Illuminate\Contracts\View\View;

/** In the story editor: start live coverage, or open the live console. */
final readonly class LivePanel implements EditorPanel
{
    public function __construct(private LiveRules $rules) {}

    public function header(int $articleId, User $user): ?View
    {
        return null;
    }

    public function panel(int $articleId, User $user): ?View
    {
        if (! $this->rules->canPost($user, $articleId)) {
            return null;
        }

        return view('live.panel', ['articleId' => $articleId, 'coverage' => Coverage::query()->find($articleId), 'canRun' => $this->rules->canRun($user, $articleId)]);
    }

    public function forms(int $articleId, User $user): ?View
    {
        return $this->rules->canRun($user, $articleId) ? view('live.panel-forms', ['articleId' => $articleId]) : null;
    }
}
