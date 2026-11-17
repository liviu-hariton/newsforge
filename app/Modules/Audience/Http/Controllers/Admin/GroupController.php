<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Controllers\Admin;

use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Models\ReaderGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Readers → Groups: members, partners, schools; access rules name them. */
final class GroupController
{
    public function index(): View
    {
        return view('audience.admin.groups.index', ['groups' => ReaderGroup::query()->withCount('members')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('audience.admin.groups.form', ['group' => new ReaderGroup, 'members' => collect()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $group = ReaderGroup::query()->create($this->validated($request));

        return to_route('admin.readers.groups.edit', $group)->with('status', __('audience.admin.group_saved'));
    }

    public function edit(ReaderGroup $group): View
    {
        return view('audience.admin.groups.form', ['group' => $group, 'members' => $group->members()->orderBy('email')->limit(200)->get()]);
    }

    public function update(Request $request, ReaderGroup $group): RedirectResponse
    {
        $group->update($this->validated($request, $group));

        return to_route('admin.readers.groups.edit', $group)->with('status', __('audience.admin.group_saved'));
    }

    /** Adds readers by e-mail address, one per line; addresses without an account are listed back. */
    public function addMembers(Request $request, ReaderGroup $group): RedirectResponse
    {
        $request->validate(['emails' => ['required', 'string', 'max:20000']]);
        $emails = array_values(array_unique(array_filter(array_map(static fn (string $line): string => Str::lower(trim($line)), preg_split('/[\s,;]+/', $request->string('emails')->value()) ?: []))));
        $readers = Reader::query()->whereIn('email', $emails)->pluck('id', 'email')->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all();
        $group->members()->syncWithoutDetaching(array_fill_keys(array_values($readers), ['created_at' => now()]));
        $missing = array_values(array_diff($emails, array_keys($readers)));

        return back()->with('status', trans_choice('audience.admin.members_added', count($readers), ['count' => count($readers)]))->with('missing', $missing);
    }

    public function removeMember(ReaderGroup $group, Reader $reader): RedirectResponse
    {
        $group->members()->detach($reader->id);

        return back()->with('status', __('audience.admin.member_removed'));
    }

    public function destroy(ReaderGroup $group): RedirectResponse
    {
        $group->delete();

        return to_route('admin.readers.groups.index')->with('status', __('audience.admin.group_deleted'));
    }

    /** @return array{name: string, description: ?string, email_domain: ?string} */
    private function validated(Request $request, ?ReaderGroup $group = null): array
    {
        // "@school.ro" and "School.ro" mean the same domain.
        $request->merge(['email_domain' => Str::lower(ltrim($request->string('email_domain')->trim()->value(), '@'))]);
        $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('reader_groups', 'name')->ignore($group?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'email_domain' => ['nullable', 'string', 'max:190', 'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/i'],
        ]);

        return [
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->filled('description') ? $request->string('description')->trim()->value() : null,
            'email_domain' => $request->filled('email_domain') ? $request->string('email_domain')->value() : null,
        ];
    }
}
