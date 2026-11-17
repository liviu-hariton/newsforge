<?php

declare(strict_types=1);

namespace App\Modules\Content\Contracts;

/** The panels other modules add to the story editor, in registration order. */
interface EditorPanels
{
    /** @param class-string<EditorPanel> $panel */
    public function add(string $panel): void;

    /** @return list<EditorPanel> */
    public function all(): array;
}
