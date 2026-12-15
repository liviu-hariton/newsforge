<?php

declare(strict_types=1);

namespace App\Modules\Wire\Actions;

use App\Models\User;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use App\Modules\Wire\Models\WireItem;

/**
 * Starts a draft from a wire item: the wire's headline and summary as a
 * starting point, the person as its writer. The wire text stays beside the
 * story in the editor, to rewrite from, never copied into it.
 */
final readonly class RewriteItem
{
    public function __construct(private Stories $stories) {}

    public function handle(WireItem $item, User $user, string $locale): int
    {
        if ($item->article_id !== null && $this->stories->find($item->article_id) instanceof StoryData) {
            return $item->article_id;
        }

        $id = $this->stories->start($item->headline, $item->summary, $locale, $user->id, $user->id);
        $item->forceFill(['status' => WireItem::USED, 'article_id' => $id, 'handled_by' => $user->id])->save();
        activity('wire')->causedBy($user)->performedOn($item)->withProperties(['article_id' => $id])->log('rewritten from the wire');

        return $id;
    }
}
