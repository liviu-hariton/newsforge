<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Actions;

use App\Modules\Fediverse\Data\RemoteActor;
use App\Modules\Fediverse\Jobs\ProcessActivity;
use App\Modules\Fediverse\Models\FediverseActivity;
use App\Modules\Fediverse\Support\Accounts;
use App\Modules\Fediverse\Support\HttpSignature;
use App\Modules\Fediverse\Support\RemoteActors;
use App\Modules\Platform\Contracts\Editions;
use Illuminate\Http\Request;

/**
 * An activity posted to an inbox: the signature is checked against the sender's published key, then a follow, an
 * unfollow or an account deletion is kept as received and handled on the queue, once. Everything else (replies,
 * boosts, likes) is answered and dropped: nothing from other servers is shown on the site.
 */
final readonly class ReceiveActivity
{
    public const array HANDLED = ['Follow', 'Undo', 'Delete'];

    public const int MAX_BYTES = 262_144;

    public function __construct(private Accounts $accounts, private RemoteActors $actors, private Editions $editions) {}

    /** @return int the HTTP status to answer */
    public function handle(Request $request, ?string $locale): int
    {
        $body = $request->getContent();

        if (strlen($body) > self::MAX_BYTES) {
            return 413;
        }

        $activity = json_decode($body, true);

        if (! is_array($activity) || ! is_string($activity['type'] ?? null) || ! is_string($activity['actor'] ?? null)) {
            return 400;
        }

        if (! $this->verified($request, $body, $activity, $activity['actor'])) {
            return 401;
        }

        if (! in_array($activity['type'], self::HANDLED, true)) {
            return 202;
        }

        $stored = FediverseActivity::query()->firstOrCreate(
            ['activity_hash' => hash('sha256', is_string($activity['id'] ?? null) ? $activity['id'] : $body)],
            ['locale' => $locale ?? $this->target($activity), 'type' => $activity['type'], 'actor' => $activity['actor'], 'payload' => $activity],
        );

        if ($stored->wasRecentlyCreated) {
            dispatch(new ProcessActivity($stored->id));
        }

        return 202;
    }

    /** @param array<mixed> $activity */
    private function verified(Request $request, string $body, array $activity, string $actor): bool
    {
        $parsed = HttpSignature::parse((string) $request->header('signature'));

        if ($parsed === null) {
            return false;
        }

        $headers = [];

        foreach ($request->headers->all() as $name => $values) {
            if (is_string($values[0] ?? null)) {
                $headers[mb_strtolower((string) $name)] = $values[0];
            }
        }

        foreach ([false, true] as $fresh) {
            $remote = $this->actors->forKey($parsed['keyId'], $fresh);

            if ($remote instanceof RemoteActor && $remote->id === $actor && HttpSignature::verify($parsed, $request->method(), $request->getRequestUri(), $headers, $body, $remote->publicKeyPem)) {
                return true;
            }
        }

        // A deleted account signs its own Delete with a key that is gone with it: believed when its server says so.
        $object = $activity['object'] ?? null;

        return ($activity['type'] ?? null) === 'Delete' && ($object === $actor || (is_array($object) && ($object['id'] ?? null) === $actor)) && $this->actors->gone($actor);
    }

    /**
     * Which edition's account a shared-inbox activity is for: the account it follows or unfollows, else the main one.
     *
     * @param  array<mixed>  $activity
     */
    private function target(array $activity): string
    {
        $object = $activity['object'] ?? null;
        $candidates = [is_string($object) ? $object : null, is_array($object) && is_string($object['object'] ?? null) ? $object['object'] : null];

        foreach ($this->editions->enabled() as $locale) {
            if (in_array($this->accounts->actorId($locale), $candidates, true)) {
                return $locale;
            }
        }

        return $this->editions->default();
    }
}
