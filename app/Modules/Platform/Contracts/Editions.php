<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

/**
 * The language editions switched on, for routing, hreflang and forms.
 */
interface Editions
{
    public function default(): string;

    /** @return list<string> the switched-on locales, the default first */
    public function enabled(): array;

    public function isEnabled(string $locale): bool;

    /** "" for the default edition, "/en" for the others. */
    public function prefix(string $locale): string;

    /** The edition being served (the app locale when it is switched on, else the default). */
    public function current(): string;
}
