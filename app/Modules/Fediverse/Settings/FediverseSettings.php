<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Settings;

use Spatie\LaravelSettings\Settings;

/** Settings → Fediverse: the switch, and the newsroom's signing key pair (made on first use, the private key encrypted). */
final class FediverseSettings extends Settings
{
    public bool $enabled = false;

    public string $public_key = '';

    public string $private_key = '';

    public static function group(): string
    {
        return 'fediverse';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['private_key'];
    }
}
