<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * One entry in the admin sidebar. Modules add theirs through
 * Contracts\AdminMenu in their service provider's boot().
 */
final readonly class MenuItem
{
    /**
     * @param  string  $label  translation key, e.g. "catalog.menu.products"
     * @param  string  $route  route name the entry links to
     * @param  string  $active  route pattern that marks the entry as current, e.g. "admin.products.*"
     * @param  int  $order  position in the sidebar, lowest first
     * @param  list<string>  $permissions  shown to staff holding any of these; empty means everyone
     */
    public function __construct(
        public string $label,
        public string $route,
        public string $icon,
        public string $active,
        public int $order = 100,
        public array $permissions = [],
    ) {}
}
