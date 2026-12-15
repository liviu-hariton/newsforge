<?php

declare(strict_types=1);

namespace App\Modules\Push\Support;

use App\Modules\Push\Settings\PushSettings;
use Minishlink\WebPush\VAPID as VapidKeys;
use RuntimeException;

/** The newsroom's VAPID key pair: made the first time it is needed, then kept. The private key never leaves the server. */
final readonly class Vapid
{
    public function __construct(private PushSettings $settings) {}

    public function publicKey(): string
    {
        $this->ensure();

        return $this->settings->vapid_public;
    }

    /** @return array{subject: string, publicKey: string, privateKey: string} */
    public function credentials(): array
    {
        $this->ensure();

        return ['subject' => config()->string('app.url'), 'publicKey' => $this->settings->vapid_public, 'privateKey' => $this->settings->vapid_private];
    }

    private function ensure(): void
    {
        if ($this->settings->vapid_public !== '' && $this->settings->vapid_private !== '') {
            return;
        }

        $keys = VapidKeys::createVapidKeys();

        if (! is_string($keys['publicKey'] ?? null) || ! is_string($keys['privateKey'] ?? null)) {
            throw new RuntimeException('Could not make the Web Push keys.');
        }

        $this->settings->vapid_public = $keys['publicKey'];
        $this->settings->vapid_private = $keys['privateKey'];
        $this->settings->save();
    }
}
