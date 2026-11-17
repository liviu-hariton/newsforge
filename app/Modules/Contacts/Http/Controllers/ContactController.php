<?php

declare(strict_types=1);

namespace App\Modules\Contacts\Http\Controllers;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Contacts\Actions\SaveContact;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Contacts\Models\ContactLink;
use App\Modules\Contacts\Support\ContactRules;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Taxonomy\Contracts\Terms;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/** The contacts directory: list, add, edit, see details (logged), export and delete. */
final class ContactController
{
    public function index(Request $request): View
    {
        $user = $this->user($request);
        $search = $request->string('q')->trim()->value();
        $contacts = ContactRules::visibleTo(Contact::query(), $user)
            ->when($search !== '', static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q
                ->where('name', 'ILIKE', '%'.$search.'%')->orWhere('organisation', 'ILIKE', '%'.$search.'%')
                ->orWhere('role', 'ILIKE', '%'.$search.'%')->orWhere('notes', 'ILIKE', '%'.$search.'%')))
            ->withCount('links')->orderBy('name')->paginate(30)->withQueryString();

        return view('contacts.index', ['contacts' => $contacts, 'search' => $search]);
    }

    public function create(Request $request, Terms $terms): View
    {
        return $this->form(new Contact, $terms);
    }

    public function store(Request $request, SaveContact $save): RedirectResponse
    {
        $user = $this->user($request);
        $contact = $save->handle(new Contact, $this->validated($request), $this->links($request), $user->id);

        return to_route('admin.contacts.show', $contact)->with('status', __('contacts.saved'));
    }

    public function show(Request $request, Terms $terms, Stories $stories, Contact $contact): View
    {
        $user = $this->user($request);
        abort_unless(ContactRules::canSee($user, $contact), 404);
        $links = $contact->links()->get()->groupBy('linkable_type');
        $revealed = $request->session()->get('contacts.revealed') === $contact->id;

        return view('contacts.show', [
            'contact' => $contact,
            'revealed' => $revealed,
            'canEdit' => ContactRules::canEdit($user, $contact),
            'stories' => $stories->many(array_values(array_map(static fn (ContactLink $l): int => $l->linkable_id, $links->get('article')?->all() ?? []))),
            'terms' => [
                'category' => $terms->many(Terms::CATEGORY, array_values(array_map(static fn (ContactLink $l): int => $l->linkable_id, $links->get('category')?->all() ?? []))),
                'tag' => $terms->many(Terms::TAG, array_values(array_map(static fn (ContactLink $l): int => $l->linkable_id, $links->get('tag')?->all() ?? []))),
                'topic' => $terms->many(Terms::TOPIC, array_values(array_map(static fn (ContactLink $l): int => $l->linkable_id, $links->get('topic')?->all() ?? []))),
            ],
            'audit' => Activity::query()->with('causer')->where('log_name', 'contacts')->where('subject_type', $contact->getMorphClass())->where('subject_id', $contact->id)->latest()->limit(20)->get(),
        ]);
    }

    /** Shows phone and e-mail once; every time is in the activity log (GDPR). */
    public function reveal(Request $request, Contact $contact): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless(ContactRules::canSee($user, $contact), 404);
        activity('contacts')->causedBy($user)->performedOn($contact)->log('viewed phone and e-mail');

        return to_route('admin.contacts.show', $contact)->with('contacts.revealed', $contact->id);
    }

    public function edit(Request $request, Terms $terms, Contact $contact): View
    {
        abort_unless(ContactRules::canEdit($this->user($request), $contact), 403);

        return $this->form($contact, $terms);
    }

    public function update(Request $request, SaveContact $save, Contact $contact): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless(ContactRules::canEdit($user, $contact), 403);
        $save->handle($contact, $this->validated($request), $this->links($request), $user->id, $request->boolean('clear_details'));
        activity('contacts')->causedBy($user)->performedOn($contact)->log('edited');

        return to_route('admin.contacts.show', $contact)->with('status', __('contacts.saved'));
    }

    /** Everything kept about the contact, for a data request (GDPR Art. 15). */
    public function export(Request $request, Contact $contact): JsonResponse
    {
        $user = $this->user($request);
        abort_unless($user->can(Permission::ContactsManage->value), 403);
        activity('contacts')->causedBy($user)->performedOn($contact)->log('exported');

        return response()->json([
            'name' => $contact->name,
            'organisation' => $contact->organisation,
            'role' => $contact->role,
            'notes' => $contact->notes,
            'email' => $contact->email,
            'phone' => $contact->phone,
            'other' => $contact->other,
            'created_at' => $contact->created_at->toIso8601String(),
            'updated_at' => $contact->updated_at->toIso8601String(),
            'links' => $contact->links()->get(['linkable_type', 'linkable_id'])->toArray(),
        ], 200, ['Content-Disposition' => 'attachment; filename="contact-'.$contact->id.'.json"', 'Cache-Control' => 'no-store']);
    }

    /** Erasure (GDPR Art. 17): the contact and its links go; the log keeps who deleted it. */
    public function destroy(Request $request, Contact $contact): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($user->can(Permission::ContactsManage->value), 403);
        activity('contacts')->causedBy($user)->withProperties(['contact_id' => $contact->id])->log('deleted a contact');
        $contact->delete();

        return to_route('admin.contacts.index')->with('status', __('contacts.deleted'));
    }

    private function form(Contact $contact, Terms $terms): View
    {
        $linked = $contact->exists ? $contact->links()->get()->groupBy('linkable_type')->map(static fn (Collection $group): array => $group->pluck('linkable_id')->all())->all() : [];

        return view('contacts.form', [
            'contact' => $contact,
            'categories' => $terms->categoryTree(),
            'tags' => $terms->all(Terms::TAG),
            'topics' => $terms->topics(),
            'linked' => $linked,
        ]);
    }

    /** @return array{name: string, organisation: ?string, role: ?string, notes: ?string, email: ?string, phone: ?string, other: ?string, is_sensitive: bool} */
    private function validated(Request $request): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'organisation' => ['nullable', 'string', 'max:200'],
            'role' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:60'],
            'other' => ['nullable', 'string', 'max:500'],
            'category_ids.*' => ['integer'],
            'tag_ids.*' => ['integer'],
            'topic_ids.*' => ['integer'],
        ]);

        $text = static fn (string $key): ?string => $request->filled($key) ? $request->string($key)->value() : null;

        return [
            'name' => $request->string('name')->value(),
            'organisation' => $text('organisation'),
            'role' => $text('role'),
            'notes' => $text('notes'),
            'email' => $text('email'),
            'phone' => $text('phone'),
            'other' => $text('other'),
            'is_sensitive' => $request->boolean('is_sensitive'),
        ];
    }

    /** @return array{category: list<int>, tag: list<int>, topic: list<int>} */
    private function links(Request $request): array
    {
        $ids = static fn (string $key): array => array_values(array_unique(array_map(static fn (mixed $v): int => is_numeric($v) ? (int) $v : 0, array_filter((array) $request->input($key, []), is_numeric(...)))));

        return ['category' => $ids('category_ids'), 'tag' => $ids('tag_ids'), 'topic' => $ids('topic_ids')];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
