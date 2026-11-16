<?php

declare(strict_types=1);

namespace App\Modules\Taxonomy\Contracts;

/**
 * Which module renders which kind of public path. The special type "home"
 * renders an edition's front page.
 */
interface SlugHandlers
{
    public const string HOME = 'home';

    /** @param class-string<SlugHandler> $handler */
    public function register(string $type, string $handler): void;

    public function for(string $type): ?SlugHandler;
}
