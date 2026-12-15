<?php

declare(strict_types=1);

namespace App\Modules\Membership\Access;

use App\Modules\Audience\Data\ReaderView;
use App\Modules\Membership\Models\Group;
use App\Modules\Membership\Models\GroupMember;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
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

        $ids = array_keys($groups);

        if (GroupMember::query()->where('reader_id', $reader->id)->whereIn('group_id', $ids)->exists()) {
            return true;
        }

        return $reader->verified && $this->joinByDomain($reader, $groups);
    }

    /** Forgets the cached list; called whenever a group changes. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @param  array<int, array{ranges: list<string>, domains: list<string>, seats: int|null}>  $groups */
    private function joinByDomain(ReaderView $reader, array $groups): bool
    {
        $domain = mb_strtolower(substr(strrchr($reader->email, '@') ?: '', 1));

        foreach ($groups as $id => $group) {
            if ($domain === '' || ! in_array($domain, $group['domains'], true)) {
                continue;
            }

            if ($group['seats'] !== null && GroupMember::query()->where('group_id', $id)->count() >= $group['seats']) {
                continue;
            }

            try {
                GroupMember::query()->create(['group_id' => $id, 'reader_id' => $reader->id, 'via' => 'domain', 'created_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                // Two first reads at once: the seat is already there.
            }

            return true;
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
