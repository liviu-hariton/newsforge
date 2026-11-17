<?php

declare(strict_types=1);

namespace App\Modules\Contacts\Panels;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Contacts\Support\ContactRules;
use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Content\Data\StoryData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/**
 * Contacts in the story editor: those linked to the story, and those linked
 * to its section, tags and topics ("call these people about this").
 */
final readonly class ContactsPanel implements EditorPanel
{
    public function __construct(private Stories $stories) {}

    public function header(int $articleId, User $user): ?View
    {
        return null;
    }

    public function panel(int $articleId, User $user): ?View
    {
        $story = $this->stories->find($articleId);

        if (! $story instanceof StoryData || ! $user->can(Permission::ContactsView->value)) {
            return null;
        }

        $visible = ContactRules::visibleTo(Contact::query(), $user);
        $linked = (clone $visible)->whereHas('links', static fn (Builder $q): Builder => $q->where('linkable_type', 'article')->where('linkable_id', $articleId))->orderBy('name')->get();
        $related = (clone $visible)->whereKeyNot($linked->modelKeys())->whereHas('links', static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q
            ->where(static fn (Builder $q): Builder => $q->where('linkable_type', 'category')->where('linkable_id', $story->categoryId ?? 0))
            ->orWhere(static fn (Builder $q): Builder => $q->where('linkable_type', 'tag')->whereIn('linkable_id', $story->tagIds === [] ? [0] : $story->tagIds))
            ->orWhere(static fn (Builder $q): Builder => $q->where('linkable_type', 'topic')->whereIn('linkable_id', $story->topicIds === [] ? [0] : $story->topicIds))))
            ->orderBy('name')->limit(10)->get();

        return view('contacts.panel', [
            'articleId' => $articleId,
            'linked' => $linked,
            'related' => $related,
            'all' => (clone $visible)->whereKeyNot($linked->modelKeys())->orderBy('name')->limit(300)->get(['id', 'name', 'organisation']),
            'canLink' => $this->stories->canEdit($user, $articleId),
        ]);
    }

    public function forms(int $articleId, User $user): ?View
    {
        if (! $user->can(Permission::ContactsView->value) || ! $this->stories->canEdit($user, $articleId)) {
            return null;
        }

        return view('contacts.panel-forms', [
            'articleId' => $articleId,
            'linked' => ContactRules::visibleTo(Contact::query(), $user)->whereHas('links', static fn (Builder $q): Builder => $q->where('linkable_type', 'article')->where('linkable_id', $articleId))->pluck('id')->all(),
        ]);
    }
}
