<?php

declare(strict_types=1);

namespace App\Modules\Push\Settings;

use Spatie\LaravelSettings\Settings;

/** The newsroom's VAPID keys, made once on first use; the private key is stored encrypted. */
final class PushSettings extends Settings
{
    public string $vapid_public = '';

    public string $vapid_private = '';

    public static function group(): string
    {
        return 'push';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['vapid_private'];
    }
}
