<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Support;

use App\Modules\Fediverse\Data\RemoteActor;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Contracts\PublicWeb;
use App\Modules\Platform\Data\WebResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Reads accounts on other servers through PublicWeb (public addresses only), with a signed GET for servers that only
 * answer signed requests. Trusted only when the document's own id, inbox and key live on the host it was read from.
 */
final readonly class RemoteActors
{
    public const int CACHE_SECONDS = 86_400;

    private const string ACCEPT = 'application/activity+json, application/ld+json; profile="https://www.w3.org/ns/activitystreams"';

    public function __construct(
        private PublicWeb $web,
        private Accounts $accounts,
        private Keys $keys,
        private Editions $editions,
    ) {}

    /** The account a signature's key belongs to (cached for a day; $fresh reads it again, after a key change). */
    public function forKey(string $keyId, bool $fresh = false): ?RemoteActor
    {
        $cacheKey = 'fediverse.key.'.hash('sha256', $keyId);

        // Cached as plain values: the cache never unserializes objects.
        $cached = $fresh ? null : Cache::get($cacheKey);

        if (is_array($cached) && is_string($cached['id'] ?? null) && is_string($cached['inbox'] ?? null) && is_string($cached['keyId'] ?? null) && is_string($cached['publicKeyPem'] ?? null)) {
            return new RemoteActor($cached['id'], $cached['inbox'], is_string($cached['sharedInbox'] ?? null) ? $cached['sharedInbox'] : null, $cached['keyId'], $cached['publicKeyPem']);
        }

        $document = $this->fetch(strtok($keyId, '#') ?: $keyId);

        // A key published on its own (GoToSocial and others): its owner is the account.
        if ($document !== null && ! isset($document['inbox']) && is_string($document['owner'] ?? null)) {
            $document = $this->fetch($document['owner']);
        }

        $actor = $document !== null ? $this->actor($document) : null;

        if (! $actor instanceof RemoteActor || $actor->keyId !== $keyId) {
            return null;
        }

        Cache::put($cacheKey, ['id' => $actor->id, 'inbox' => $actor->inbox, 'sharedInbox' => $actor->sharedInbox, 'keyId' => $actor->keyId, 'publicKeyPem' => $actor->publicKeyPem], self::CACHE_SECONDS);

        return $actor;
    }

    public function find(string $id): ?RemoteActor
    {
        $document = $this->fetch($id);

        return $document !== null ? $this->actor($document) : null;
    }

    /** Whether an account is gone from its server (404 or 410): a Delete for it needs no signature then. */
    public function gone(string $id): bool
    {
        $response = $this->web->get($id, 1_000_000, $this->headers($id));

        return $response instanceof WebResponse && in_array($response->status, [404, 410], true);
    }

    /** @return array<string, mixed>|null */
    private function fetch(string $url): ?array
    {
        if (! str_starts_with($url, 'https://')) {
            return null;
        }

        $response = $this->web->get($url, 1_000_000, $this->headers($url));
        $json = $response?->ok() === true ? $response->json() : null;

        if ($json === null || ! is_string($json['id'] ?? null) || $this->host($json['id']) !== $this->host($url)) {
            return null;
        }

        $document = [];

        foreach ($json as $key => $value) {
            $document[(string) $key] = $value;
        }

        return $document;
    }

    /** @param array<string, mixed> $document */
    private function actor(array $document): ?RemoteActor
    {
        $id = $document['id'] ?? null;
        $inbox = $document['inbox'] ?? null;
        $key = is_array($document['publicKey'] ?? null) ? $document['publicKey'] : [];
        $endpoints = is_array($document['endpoints'] ?? null) ? $document['endpoints'] : [];
        $shared = is_string($endpoints['sharedInbox'] ?? null) ? $endpoints['sharedInbox'] : null;

        if (! is_string($id) || ! is_string($inbox) || ! is_string($key['id'] ?? null) || ! is_string($key['publicKeyPem'] ?? null)) {
            return null;
        }

        $host = $this->host($id);

        foreach ([$inbox, $shared, $key['id']] as $url) {
            if ($url !== null && (! str_starts_with($url, 'https://') || $this->host($url) !== $host)) {
                return null;
            }
        }

        if (($key['owner'] ?? $id) !== $id || openssl_pkey_get_public($key['publicKeyPem']) === false) {
            return null;
        }

        return new RemoteActor($id, $inbox, $shared, $key['id'], $key['publicKeyPem']);
    }

    /** @return array<string, string> */
    private function headers(string $url): array
    {
        $locale = $this->editions->default();

        return ['Accept' => self::ACCEPT, ...HttpSignature::sign('get', $url, null, $this->accounts->keyId($locale), $this->keys->privatePem())];
    }

    private function host(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? mb_strtolower($host) : null;
    }
}
