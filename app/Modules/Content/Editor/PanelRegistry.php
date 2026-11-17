<?php

declare(strict_types=1);

namespace App\Modules\Content\Editor;

use App\Modules\Content\Contracts\EditorPanel;
use App\Modules\Content\Contracts\EditorPanels;
use Illuminate\Contracts\Container\Container;

final class PanelRegistry implements EditorPanels
{
    /** @var list<class-string<EditorPanel>> */
    private array $panels = [];

    public function __construct(private readonly Container $container) {}

    public function add(string $panel): void
    {
        if (! in_array($panel, $this->panels, true)) {
            $this->panels[] = $panel;
        }
    }

    public function all(): array
    {
        $panels = [];

        foreach ($this->panels as $class) {
            $panel = $this->container->make($class);

            if ($panel instanceof EditorPanel) {
                $panels[] = $panel;
            }
        }

        return $panels;
    }
}
