<?php

declare(strict_types=1);

namespace App\Modules\Membership\Access;

use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Models\Group;
use App\Modules\Membership\Models\GroupMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Group plans in the access policy: a reader on one of a group's networks
 * reads in full without signing in; a signed-in reader holding a seat, or
 * with a verified address at one of its e-mail domains while seats are
 * left, reads in full too. Only groups switched on and inside their term
 * count.
 */
final readonly class GroupAccess
{
    public const string CACHE_KEY = 'membership.groups.current';

    public function allows(?Request $request, ?ReaderView $reader): bool
    {
        $groups = $this->current();

        if ($groups === []) {
            return false;
        }

        $ip = $request?->ip();

        if (is_string($ip)) {
            foreach ($groups as $group) {
                if ($group['ranges'] !== [] && IpUtils::checkIp($ip, $group['ranges'])) {
                    return true;
                }
            }
        }

        if (! $reader instanceof ReaderView) {
            return false;
        }

        $domain = $this->domain($reader);

        foreach (GroupMember::query()->where('reader_id', $reader->id)->whereIn('group_id', array_keys($groups))->get() as $seat) {
            // An invitation's seat follows the reader; a domain's seat only while their confirmed address is still
            // at one of the group's domains. A seat that no longer fits is freed for someone else.
            if ($seat->via !== 'domain' || ($reader->verified && in_array($domain, $groups[$seat->group_id]['domains'], true))) {
                return true;
            }

            $seat->delete();
        }

        return $reader->verified && $domain !== '' && $this->joinByDomain($reader->id, $domain, $groups);
    }

    /** Forgets the cached list; called whenever a group changes. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** The part of the reader's address after the @, in lower case. */
    private function domain(ReaderView $reader): string
    {
        return mb_strtolower(substr(strrchr($reader->email, '@') ?: '', 1));
    }

    /**
     * Takes a seat on the first group at the reader's domain that has one left. The group row is locked while the
     * seats are counted, so two readers cannot take the last seat at once.
     *
     * @param  array<int, array{ranges: list<string>, domains: list<string>, seats: int|null}>  $groups
     */
    private function joinByDomain(int $readerId, string $domain, array $groups): bool
    {
        foreach ($groups as $id => $group) {
            if (! in_array($domain, $group['domains'], true)) {
                continue;
            }

            $joined = DB::transaction(static function () use ($id, $group, $readerId): bool {
                Group::query()->whereKey($id)->lockForUpdate()->first();

                if ($group['seats'] !== null && GroupMember::query()->where('group_id', $id)->count() >= $group['seats']) {
                    return false;
                }

                GroupMember::query()->insertOrIgnore(['group_id' => $id, 'reader_id' => $readerId, 'via' => 'domain', 'created_at' => now()]);

                return true;
            });

            if ($joined) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, array{ranges: list<string>, domains: list<string>, seats: int|null}> the groups that count today, by id */
    private function current(): array
    {
        $cached = Cache::remember(self::CACHE_KEY, 300, static function (): array {
            $groups = [];

            foreach (Group::query()->where('is_active', true)->get() as $group) {
                if ($group->isCurrent()) {
                    $groups[$group->id] = ['ranges' => array_values($group->ip_ranges), 'domains' => array_values($group->email_domains), 'seats' => $group->seats];
                }
            }

            return $groups;
        });

        $groups = [];

        foreach (is_array($cached) ? $cached : [] as $id => $group) {
            if (is_int($id) && is_array($group)) {
                $groups[$id] = [
                    'ranges' => $this->strings($group['ranges'] ?? []),
                    'domains' => $this->strings($group['domains'] ?? []),
                    'seats' => is_int($group['seats'] ?? null) ? $group['seats'] : null,
                ];
            }
        }

        return $groups;
    }

    /** @return list<string> */
    private function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }
}
