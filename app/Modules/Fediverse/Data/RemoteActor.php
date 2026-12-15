<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Data;

/** An account on another server, as its own server describes it: where to post to it, and the key it signs with. */
final readonly class RemoteActor
{
    public function __construct(
        public string $id,
        public string $inbox,
        public ?string $sharedInbox,
        public string $keyId,
        public string $publicKeyPem,
    ) {}
}
