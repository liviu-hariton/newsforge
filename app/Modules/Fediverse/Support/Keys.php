<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Support;

use App\Modules\Fediverse\Settings\FediverseSettings;
use RuntimeException;

/** The newsroom's signing key pair: made on first use (RSA 2048, what every fediverse server reads), kept in settings. */
final readonly class Keys
{
    public function __construct(private FediverseSettings $settings) {}

    public function publicPem(): string
    {
        $this->ensure();

        return $this->settings->public_key;
    }

    public function privatePem(): string
    {
        $this->ensure();

        return $this->settings->private_key;
    }

    private function ensure(): void
    {
        if ($this->settings->public_key !== '' && $this->settings->private_key !== '') {
            return;
        }

        // Another process may have made the pair since these settings were read: never replace a key in use.
        $this->settings->refresh();

        if ($this->settings->public_key !== '' && $this->settings->private_key !== '') {
            return;
        }

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $private = '';
        $details = $key === false ? false : openssl_pkey_get_details($key);

        if ($key === false || ! openssl_pkey_export($key, $private) || ! is_string($private) || ! is_array($details) || ! is_string($details['key'] ?? null)) {
            throw new RuntimeException('Could not make the fediverse signing key.');
        }

        $this->settings->public_key = $details['key'];
        $this->settings->private_key = $private;
        $this->settings->save();
    }
}
