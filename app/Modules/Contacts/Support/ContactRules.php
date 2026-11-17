<?php

declare(strict_types=1);

namespace App\Modules\Contacts\Support;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Contacts\Models\Contact;
use Illuminate\Database\Eloquent\Builder;

/** Who sees and changes which contacts. */
final class ContactRules
{
    /** A protected source is seen only by whoever added it and those who manage contacts. */
    public static function canSee(User $user, Contact $contact): bool
    {
        return $user->can(Permission::ContactsView->value)
            && (! $contact->is_sensitive || $contact->created_by === $user->id || $user->can(Permission::ContactsManage->value));
    }

    public static function canEdit(User $user, Contact $contact): bool
    {
        return $user->can(Permission::ContactsManage->value) || ($contact->created_by === $user->id && $user->can(Permission::ContactsView->value));
    }

    /**
     * @param  Builder<Contact>  $query
     * @return Builder<Contact>
     */
    public static function visibleTo(Builder $query, User $user): Builder
    {
        return $user->can(Permission::ContactsManage->value)
            ? $query
            : $query->where(static fn (Builder $q): Builder => $q->where('is_sensitive', false)->orWhere('created_by', $user->id));
    }
}
