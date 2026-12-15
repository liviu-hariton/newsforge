<?php

declare(strict_types=1);

namespace App\Modules\Social\Support;

use App\Modules\Platform\Contracts\Drivers;
use App\Modules\Platform\Contracts\Editions;
use App\Modules\Platform\Data\DriverDefinition;
use App\Modules\Platform\Data\DriverFamily;
use App\Modules\Social\Contracts\SocialNetwork;
use LogicException;

/** The social accounts switched on in Settings → Integrations, and which stories each takes by itself. */
final readonly class SocialAccounts
{
    public function __construct(private Drivers $drivers, private Editions $editions) {}

    /** @return list<DriverDefinition> */
    public function all(): array
    {
        return $this->drivers->enabled(DriverFamily::Social);
    }

    public function has(string $key): bool
    {
        return $this->drivers->isEnabled(DriverFamily::Social, $key);
    }

    public function network(string $key): SocialNetwork
    {
        $network = $this->drivers->make(DriverFamily::Social, $key, SocialNetwork::class);

        if (! $network instanceof SocialNetwork) {
            throw new LogicException('The '.$key.' social driver does not post.');
        }

        return $network;
    }

    /** Whether an account posts a new story of this edition by itself (its switch on, the edition among its own). */
    public function postsAutomatically(string $key, string $locale): bool
    {
        $config = $this->drivers->config(DriverFamily::Social, $key);

        return $config->bool('auto') && in_array($locale, $this->editionsOf($key), true);
    }

    /** @return list<string> the editions an account is for: the ones listed in its settings, else the main one */
    public function editionsOf(string $key): array
    {
        $listed = [];

        foreach (explode(',', $this->drivers->config(DriverFamily::Social, $key)->string('editions')) as $locale) {
            $locale = mb_strtolower(trim($locale));

            if ($locale !== '' && $this->editions->isEnabled($locale)) {
                $listed[] = $locale;
            }
        }

        return $listed !== [] ? array_values(array_unique($listed)) : [$this->editions->default()];
    }
}
