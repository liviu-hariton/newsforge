<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Models\User;
use App\Modules\Content\Models\Article;
use App\Modules\Content\Models\LegalTakedown;

/**
 * Lifts a legal takedown: the story stays unpublished but can be edited and
 * published again. The takedown and its frozen copy stay in the archive.
 */
final readonly class LiftTakedown
{
    public function handle(LegalTakedown $takedown, string $note, User $by): void
    {
        $takedown->update(['lifted_at' => now(), 'lifted_by' => $by->id, 'lift_note' => $note]);
        Article::query()->whereKey($takedown->article_id)->update(['legal_hold_at' => null]);
        activity('content')->causedBy($by)->performedOn($takedown->article)->log('legal takedown lifted');
    }
}
