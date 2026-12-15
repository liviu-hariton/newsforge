<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Audience\Contracts\ReaderAccounts;
use App\Modules\Membership\Actions\InviteToGroup;
use App\Modules\Membership\Actions\SaveGroup;
use App\Modules\Membership\Models\Group;
use App\Modules\Membership\Models\GroupInvite;
use App\Modules\Membership\Models\GroupMember;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/** Admin → Members → Group plans (membership.manage): companies, schools and libraries that buy access for their people. */
final readonly class GroupController
{
    public const int MAX_INVITES = 200;

    public function index(): View
    {
        return view('membership.admin.groups.index', [
            'groups' => Group::query()->withCount('members')->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, SaveGroup $save): RedirectResponse
    {
        $group = $save->handle(new Group, $this->data($request));
        activity('membership')->causedBy($request->user())->performedOn($group)->log('group plan created');

        return to_route('admin.membership.groups.edit', $group)->with('status', __('membership.groups.created'));
    }

    public function edit(Group $group, ReaderAccounts $readers): View
    {
        $members = [];

        foreach ($group->members()->latest('created_at')->get() as $member) {
            $members[] = ['member' => $member, 'reader' => $readers->find($member->reader_id)];
        }

        return view('membership.admin.groups.edit', [
            'group' => $group,
            'members' => $members,
            'invites' => $group->invites()->whereNull('accepted_at')->latest()->get(),
        ]);
    }

    public function update(Request $request, SaveGroup $save, Group $group): RedirectResponse
    {
        $save->handle($group, $this->data($request));
        activity('membership')->causedBy($request->user())->performedOn($group)->log('group plan changed');

        return to_route('admin.membership.groups.edit', $group)->with('status', __('membership.groups.saved'));
    }

    public function destroy(Request $request, SaveGroup $save, Group $group): RedirectResponse
    {
        activity('membership')->causedBy($request->user())->withProperties(['name' => $group->name])->log('group plan deleted');
        $save->delete($group);

        return to_route('admin.membership.groups.index')->with('status', __('membership.groups.deleted'));
    }

    public function invite(Request $request, InviteToGroup $invite, Editions $editions, Group $group): RedirectResponse
    {
        $emails = $this->lines($request->string('emails')->value());
        validator(['emails' => $emails, 'locale' => $request->input('locale')], [
            'emails' => ['required', 'array', 'min:1', 'max:'.self::MAX_INVITES],
            'emails.*' => ['email', 'max:190'],
            'locale' => ['required', 'in:'.implode(',', $editions->enabled())],
        ], [], ['emails.*' => __('membership.groups.emails')])->validateWithBag('invite');

        $sent = $invite->handle($group, $emails, $request->string('locale')->value());
        activity('membership')->causedBy($request->user())->performedOn($group)->withProperties(['sent' => $sent])->log('group plan invitations sent');

        return back()->with('status', trans_choice('membership.groups.invited', $sent, ['count' => $sent]));
    }

    public function removeMember(Request $request, Group $group, GroupMember $member): RedirectResponse
    {
        abort_unless($member->group_id === $group->id, 404);
        $member->delete();
        activity('membership')->causedBy($request->user())->performedOn($group)->withProperties(['reader' => $member->reader_id])->log('group plan seat freed');

        return back()->with('status', __('membership.groups.removed'));
    }

    public function revokeInvite(Group $group, GroupInvite $invite): RedirectResponse
    {
        abort_unless($invite->group_id === $group->id, 404);
        $invite->delete();

        return back()->with('status', __('membership.groups.revoked'));
    }

    /** An address or a CIDR range, IPv4 or IPv6; very wide ranges (wider than /16 or /48) are refused. */
    public static function validRange(string $range): bool
    {
        [$ip, $bits] = array_pad(explode('/', $range, 2), 2, null);

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $v6 = str_contains((string) $ip, ':');

        if ($bits === null) {
            return true;
        }

        if (! ctype_digit($bits)) {
            return false;
        }

        $bits = (int) $bits;

        return $v6 ? $bits >= 48 && $bits <= 128 : $bits >= 16 && $bits <= 32 && IpUtils::checkIp((string) $ip, $range);
    }

    /** @return array{name: string, contact_name: string|null, contact_email: string|null, seats: int|null, email_domains: list<string>, ip_ranges: list<string>, starts_on: string, ends_on: string|null, is_active: bool, notes: string|null} */
    private function data(Request $request): array
    {
        $domains = array_values(array_unique(array_map(static fn (string $d): string => ltrim(mb_strtolower($d), '@'), $this->lines($request->string('email_domains')->value()))));
        $ranges = array_values(array_unique($this->lines($request->string('ip_ranges')->value())));

        $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        validator(['email_domains' => $domains, 'ip_ranges' => $ranges], [
            'email_domains' => ['array', 'max:50'],
            'email_domains.*' => ['regex:/^(?=.{3,190}$)([a-z0-9-]+\.)+[a-z]{2,}$/'],
            'ip_ranges' => ['array', 'max:100'],
        ], [], ['email_domains.*' => __('membership.groups.domains'), 'ip_ranges' => __('membership.groups.ranges')])->after(static function (Validator $validator) use ($ranges): void {
            foreach ($ranges as $range) {
                if (! self::validRange($range)) {
                    $validator->errors()->add('ip_ranges', __('membership.groups.bad_range', ['range' => $range]));
                }
            }
        })->validate();

        return [
            'name' => $request->string('name')->trim()->value(),
            'contact_name' => $request->filled('contact_name') ? $request->string('contact_name')->trim()->value() : null,
            'contact_email' => $request->filled('contact_email') ? $request->string('contact_email')->trim()->lower()->value() : null,
            'seats' => $request->filled('seats') ? $request->integer('seats') : null,
            'email_domains' => $domains,
            'ip_ranges' => $ranges,
            'starts_on' => $request->string('starts_on')->value(),
            'ends_on' => $request->filled('ends_on') ? $request->string('ends_on')->value() : null,
            'is_active' => $request->boolean('is_active'),
            'notes' => $request->filled('notes') ? $request->string('notes')->trim()->value() : null,
        ];
    }

    /** @return list<string> */
    private function lines(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/[\s,;]+/', $text) ?: []), static fn (string $l): bool => $l !== ''));
    }
}
