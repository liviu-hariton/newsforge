<?php

declare(strict_types=1);

namespace App\Modules\Storylines\Actions;

use App\Modules\Storylines\Models\Storyline;
use Illuminate\Support\Facades\DB;

/** Adds a story to a storyline (once); the storyline counts as updated. */
final readonly class AttachStory
{
    public function handle(Storyline $storyline, int $articleId, ?int $userId = null): void
    {
        $added = DB::table('storyline_articles')->insertOrIgnore([
            'storyline_id' => $storyline->id,
            'article_id' => $articleId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        if ($added > 0) {
            $storyline->touch();
        }
    }

    public function detach(Storyline $storyline, int $articleId): void
    {
        DB::table('storyline_articles')->where('storyline_id', $storyline->id)->where('article_id', $articleId)->delete();
        $storyline->touch();
    }
}
