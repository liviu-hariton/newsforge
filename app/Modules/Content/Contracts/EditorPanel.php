<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

use App\Models\User;
use Illuminate\Contracts\View\View;

/**
 * A part another module adds to the story editor's side panel (the
 * workflow, planning). `header` renders above the editor (presence, the
 * lock), `panel` inside the editor form, `forms` after it, for buttons that
 * must not submit the story.
 */
interface EditorPanel
{
    /** Shown above the editor; null when there is nothing to show. */
    public function header(int $articleId, User $user): ?View;

    /** Shown above the publishing fields; null when the panel has nothing to show. */
    public function panel(int $articleId, User $user): ?View;

    public function forms(int $articleId, User $user): ?View;
}
