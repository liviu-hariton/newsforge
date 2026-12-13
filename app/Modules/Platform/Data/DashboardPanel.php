<?php

declare(strict_types=1);

namespace App\Modules\Platform\Data;

/**
 * A dashboard panel: a Blade view of the module that adds it, with its data.
 * Main panels take the wide column, side panels the narrow one.
 */
final readonly class DashboardPanel
{
    public const string MAIN = 'main';

    public const string SIDE = 'side';

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $title,
        public string $view,
        public array $data = [],
        public string $column = self::MAIN,
        public ?string $url = null,
        public ?string $linkLabel = null,
    ) {}
}
