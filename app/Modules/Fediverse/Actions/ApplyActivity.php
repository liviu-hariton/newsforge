<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Actions;

use App\Modules\Fediverse\Data\RemoteActor;
use App\Modules\Fediverse\Jobs\Deliver;
use App\Modules\Fediverse\Models\FediverseActivity;
use App\Modules\Fediverse\Models\FediverseFollower;
use App\Modules\Fediverse\Support\Accounts;
use App\Modules\Fediverse\Support\RemoteActors;

/** A received follow is accepted (and answered), an unfollow forgets the follower, a deleted account goes everywhere. */
final readonly class ApplyActivity
{
    public function __construct(private Accounts $accounts, private RemoteActors $actors) {}

    public function handle(FediverseActivity $activity): void
    {
        if ($activity->processed_at !== null) {
            return;
        }

        $payload = $activity->payload;
        $object = $payload['object'] ?? null;

        match ($activity->type) {
            'Follow' => $this->follow($activity, $payload, $object),
            'Undo' => is_array($object) && ($object['type'] ?? null) === 'Follow'
                ? FediverseFollower::query()->where('locale', $activity->locale)->where('actor', $activity->actor)->delete()
                : null,
            'Delete' => $object === $activity->actor || (is_array($object) && ($object['id'] ?? null) === $activity->actor)
                ? FediverseFollower::query()->where('actor', $activity->actor)->delete()
                : null,
            default => null,
        };

        $activity->update(['processed_at' => now()]);
    }

    /** @param array<string, mixed> $payload */
    private function follow(FediverseActivity $activity, array $payload, mixed $object): void
    {
        if (! $this->accounts->enabled() || $object !== $this->accounts->actorId($activity->locale)) {
            return;
        }

        $remote = $this->actors->find($activity->actor);

        if (! $remote instanceof RemoteActor) {
            return;
        }

        FediverseFollower::query()->updateOrCreate(
            ['locale' => $activity->locale, 'actor' => $remote->id],
            ['inbox' => $remote->inbox, 'shared_inbox' => $remote->sharedInbox, 'follow_id' => is_string($payload['id'] ?? null) ? $payload['id'] : null],
        );

        $accept = json_encode($this->accounts->accept($activity->locale, $payload), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        dispatch(new Deliver($remote->inbox, $accept, $activity->locale));
    }
}
