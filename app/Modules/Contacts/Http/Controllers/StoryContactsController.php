<?php

declare(strict_types=1);

namespace App\Modules\Contacts\Http\Controllers;

use App\Models\User;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Contacts\Models\ContactLink;
use App\Modules\Contacts\Support\ContactRules;
use App\Modules\Content\Contracts\Stories;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Linking contacts to a story from the story editor ("call these people about this"). */
final class StoryContactsController
{
    public function link(Request $request, Stories $stories, int $story): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($stories->canEdit($user, $story), 403);
        $contact = Contact::query()->findOrFail($request->integer('contact_id'));
        abort_unless(ContactRules::canSee($user, $contact), 404);
        ContactLink::query()->firstOrCreate(['contact_id' => $contact->id, 'linkable_type' => 'article', 'linkable_id' => $story], ['created_at' => now()]);

        return to_route('admin.content.articles.edit', $story)->with('status', __('contacts.linked'));
    }

    public function unlink(Request $request, Stories $stories, int $story, Contact $contact): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($stories->canEdit($user, $story), 403);
        abort_unless(ContactRules::canSee($user, $contact), 404);
        ContactLink::query()->where('contact_id', $contact->id)->where('linkable_type', 'article')->where('linkable_id', $story)->delete();

        return to_route('admin.content.articles.edit', $story)->with('status', __('contacts.unlinked'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
