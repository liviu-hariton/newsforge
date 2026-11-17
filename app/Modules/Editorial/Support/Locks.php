<?php

declare(strict_types=1);

namespace App\Modules\Editorial\Support;

use App\Models\User;
use App\Modules\Content\Contracts\EditLock;
use App\Modules\Content\Contracts\Stories;
use App\Modules\Editorial\Events\LockChanged;
use App\Modules\Editorial\Models\Lock;
use App\Modules\Editorial\Models\Transition;
use App\Modules\Platform\Contracts\StaffNotifier;
use App\Modules\Platform\Data\AlertType;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;

/**
 * Editing locks and presence (PLAN › Editorial workflow). The lock is in the
 * database, so it holds across servers and survives Reverb being down; who
 * else has the story open is kept in the cache, renewed by each heartbeat.
 * Reverb pushes changes at once when it runs; the heartbeat catches up
 * within its interval when it does not.
 */
final readonly class Locks implements EditLock
{
    /** Seconds a viewer stays listed after their last heartbeat. */
    private const int PRESENT_FOR = 45;

    public function __construct(private Repository $cache, private StaffNotifier $notifier, private Stories $stories) {}

    public function holder(int $articleId): ?array
    {
        $lock = Lock::query()->with('user:id,name')->find($articleId);

        return $lock instanceof Lock && ! $lock->isStale() ? ['id' => $lock->user_id, 'name' => $lock->user->name] : null;
    }

    /**
     * A heartbeat from an open editor: renews presence, and the lock when the
     * user is editing and nobody else holds it.
     *
     * @return array{lock: array{id: int, name: string}|null, viewers: list<array{id: int, name: string}>}
     */
    public function beat(int $articleId, User $user, bool $editing): array
    {
        $viewers = $this->present($articleId, $user);

        if ($editing) {
            DB::transaction(function () use ($articleId, $user): void {
                $lock = Lock::query()->lockForUpdate()->find($articleId);

                if (! $lock instanceof Lock || $lock->isStale()) {
                    Lock::query()->updateOrCreate(['article_id' => $articleId], ['user_id' => $user->id, 'acquired_at' => now(), 'heartbeat_at' => now()]);
                    DB::afterCommit(static fn () => self::tell(new LockChanged($articleId, $user->id, $user->name), others: true));
                } elseif ($lock->user_id === $user->id) {
                    $lock->update(['heartbeat_at' => now()]);
                }
            });
        }

        return ['lock' => $this->holder($articleId), 'viewers' => $viewers];
    }

    /** Takes the lock from its holder; logged in the workflow history, and the holder is told. */
    public function takeOver(int $articleId, User $user): void
    {
        $previous = Lock::query()->find($articleId);
        Lock::query()->updateOrCreate(['article_id' => $articleId], ['user_id' => $user->id, 'acquired_at' => now(), 'heartbeat_at' => now()]);

        if ($previous instanceof Lock && $previous->user_id !== $user->id) {
            Transition::query()->create(['article_id' => $articleId, 'event' => 'takeover', 'user_id' => $user->id, 'note' => $previous->user()->value('name'), 'created_at' => now()]);
            self::tell(new LockChanged($articleId, $user->id, $user->name, $previous->user_id));
            $this->notifier->notify([$previous->user_id], AlertType::EditingTaken, (string) $this->stories->find($articleId)?->headline, null, route('admin.content.articles.edit', $articleId), $user->id);
        }
    }

    public function release(int $articleId, User $user): void
    {
        if (Lock::query()->where('article_id', $articleId)->where('user_id', $user->id)->delete() > 0) {
            self::tell(new LockChanged($articleId, null, null), others: true);
        }

        $this->forget($articleId, $user);
    }

    /** Locks without a heartbeat for too long (the scheduler, every minute). */
    public function releaseStale(): int
    {
        $released = Lock::query()->where('heartbeat_at', '<', now()->subSeconds(Lock::STALE_AFTER))->delete();

        return is_int($released) ? $released : 0;
    }

    /**
     * @return list<array{id: int, name: string}> the others with the story open
     */
    private function present(int $articleId, User $user): array
    {
        $key = 'presence:story:'.$articleId;

        $update = function () use ($key, $user): array {
            $now = now()->getTimestamp();
            /** @var array<int, array{name: string, at: int}> $seen */
            $seen = (array) $this->cache->get($key, []);
            $seen[$user->id] = ['name' => $user->name, 'at' => $now];
            $seen = array_filter($seen, static fn (array $entry): bool => $entry['at'] >= $now - self::PRESENT_FOR);
            $this->cache->put($key, $seen, self::PRESENT_FOR * 2);
            $others = [];

            foreach ($seen as $id => $entry) {
                if ($id !== $user->id) {
                    $others[] = ['id' => (int) $id, 'name' => $entry['name']];
                }
            }

            return $others;
        };

        // One heartbeat at a time per story, so two editors opening it together both appear.
        $store = $this->cache->getStore();

        /** @var list<array{id: int, name: string}> $others */
        $others = $store instanceof LockProvider ? $store->lock($key.':lock', 3)->block(2, $update) : $update();

        return $others;
    }

    /**
     * Pushes a change over Reverb. A Reverb that is down must not break
     * editing: the heartbeat brings the same news a few seconds later.
     */
    private static function tell(LockChanged $event, bool $others = false): void
    {
        rescue(static function () use ($event, $others): void {
            $pending = broadcast($event);

            if ($others) {
                $pending->toOthers();
            }
        }, report: false);
    }

    private function forget(int $articleId, User $user): void
    {
        $key = 'presence:story:'.$articleId;
        $seen = (array) $this->cache->get($key, []);
        unset($seen[$user->id]);
        $this->cache->put($key, $seen, self::PRESENT_FOR * 2);
    }
}
