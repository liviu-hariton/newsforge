<?php

declare(strict_types=1);

namespace App\Modules\Wire\Panels;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Wire\Models\WireItem;
use Illuminate\Contracts\View\View;

/** The wire copy a story is rewritten from, beside it in the editor. */
final readonly class WirePanel implements EditorPanel
{
    public function header(int $articleId, User $user): ?View
    {
        return null;
    }

    public function panel(int $articleId, User $user): ?View
    {
        if (! $user->can(Permission::WireView->value)) {
            return null;
        }

        $item = WireItem::query()->with('source:id,name')->where('article_id', $articleId)->latest('id')->first();

        return $item instanceof WireItem ? view('wire.panel', ['item' => $item]) : null;
    }

    public function forms(int $articleId, User $user): ?View
    {
        return null;
    }
}
