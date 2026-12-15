<?php

declare(strict_types=1);

namespace App\Modules\Fediverse\Actions;

use App\Modules\Fediverse\Settings\FediverseSettings;
use App\Modules\Fediverse\Support\Keys;

/**
 * Turns the fediverse accounts on or off (Settings → Fediverse). Off, every address answers 404 and nothing is sent;
 * followers and the key are kept, so switching back on carries on where it stopped.
 */
final readonly class SwitchFediverse
{
    public function __construct(private FediverseSettings $settings, private Keys $keys) {}

    public function handle(bool $on): void
    {
        $this->settings->enabled = $on;
        $this->settings->save();

        if ($on) {
            $this->keys->publicPem();
        }
    }
}
