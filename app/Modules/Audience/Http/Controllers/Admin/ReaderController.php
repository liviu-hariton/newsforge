<?php

declare(strict_types=1);

namespace App\Modules\Audience\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Models\User;
use App\Modules\Audience\Actions\EraseReader;
use App\Modules\Audience\Contracts\ReaderGroups;
use App\Modules\Audience\Contracts\ReaderLists;
use App\Modules\Audience\Models\Reader;
use App\Modules\Audience\Models\ReaderGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Settings → Readers: find an account, close or reopen it, put it in groups, erase it. */
final class ReaderController
{
    public function index(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:190'], 'status' => ['nullable', Rule::in(['unverified', 'closed'])]]);
        $search = $request->string('q')->trim()->value();
        $status = $request->string('status')->value();

        $readers = Reader::query()
            ->when($search !== '', static fn (Builder $q): Builder => $q->where(static fn (Builder $q): Builder => $q->where('email', 'ILIKE', '%'.$search.'%')->orWhere('name', 'ILIKE', '%'.$search.'%')))
            ->when($status === 'unverified', static fn (Builder $q): Builder => $q->whereNull('email_verified_at'))
            ->when($status === 'closed', static fn (Builder $q): Builder => $q->whereNotNull('banned_at'))
            ->latest()->paginate(30)->withQueryString();

        return view('audience.admin.readers.index', ['readers' => $readers, 'search' => $search, 'status' => $status, 'total' => Reader::query()->count()]);
    }

    public function show(Reader $reader, ReaderLists $lists, ReaderGroups $groups): View
    {
        $follows = $lists->follows($reader->id);

        return view('audience.admin.readers.show', [
            'reader' => $reader,
            'saved' => $lists->savedCount($reader->id),
            'follows' => array_sum(array_map(count(...), $follows)),
            'memberOf' => $groups->of($reader->id),
            'manual' => DB::table('reader_group_members')->where('reader_id', $reader->id)->pluck('reader_group_id')->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all(),
            'groups' => ReaderGroup::query()->orderBy('name')->get(),
            'identities' => $reader->identities()->pluck('provider')->all(),
        ]);
    }

    /** Closing signs the reader out everywhere and keeps them out; reopening lets them back in. */
    public function status(Request $request, Reader $reader): RedirectResponse
    {
        $close = $request->boolean('close');
        $reader->update(['banned_at' => $close ? now() : null]);
        activity('readers')->causedBy($this->user($request))->performedOn($reader)->log($close ? 'closed' : 'reopened');

        return back()->with('status', __($close ? 'audience.admin.closed' : 'audience.admin.reopened'));
    }

    public function groups(Request $request, Reader $reader): RedirectResponse
    {
        $request->validate(['groups' => ['array'], 'groups.*' => ['integer', 'exists:reader_groups,id']]);
        $ids = array_values(array_unique(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, (array) $request->input('groups', []))));
        $reader->belongsToMany(ReaderGroup::class, 'reader_group_members')->syncWithPivotValues($ids, ['created_at' => now()]);
        activity('readers')->causedBy($this->user($request))->performedOn($reader)->withProperties(['groups' => $ids])->log('changed groups');

        return back()->with('status', __('audience.admin.groups_saved'));
    }

    public function destroy(Request $request, Reader $reader, EraseReader $erase): RedirectResponse
    {
        $user = $this->user($request);
        abort_unless($user->can(Permission::ReadersManage->value), 403);
        activity('readers')->causedBy($user)->withProperties(['reader_id' => $reader->id])->log('erased a reader account');
        $erase->handle($reader);

        return to_route('admin.readers.index')->with('status', __('audience.admin.erased'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
