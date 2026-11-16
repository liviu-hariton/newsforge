<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\View\Component;
use InvalidArgumentException;
use Override;

/**
 * An inline SVG icon: Tabler Icons (outline) or Newsforge's own `nf-*` set,
 * drawn on the same 24 grid (DESIGN.md §6). Icons come from
 * resources/icons/{tabler,nf}, synced by `npm run assets` from
 * resources/icons/manifest.json.
 *
 * Decorative by default (aria-hidden); pass a label for an icon that carries
 * meaning on its own.
 */
final class Icon extends Component
{
    /** @var array<string, string> */
    private static array $drawings = [];

    public function __construct(
        public string $name,
        public int $size = 20,
        public ?string $label = null,
    ) {}

    public static function drawing(string $name): string
    {
        if (isset(self::$drawings[$name])) {
            return self::$drawings[$name];
        }

        if (preg_match('/^[a-z0-9-]+$/', $name) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid icon name "%s".', $name));
        }

        $set = str_starts_with($name, 'nf-') ? 'nf' : 'tabler';
        $path = resource_path(sprintf('icons/%s/%s.svg', $set, $name));

        if (! is_file($path)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown icon "%s": add it to resources/icons/manifest.json and run `npm run assets`.',
                $name,
            ));
        }

        return self::$drawings[$name] = trim((string) file_get_contents($path));
    }

    /**
     * Stroke 1.75 at 16 and 20 px, 1.5 at 24 to 32 px, 1.25 from 40 px (empty states); _docs/design › Icons.
     */
    public function strokeWidth(): string
    {
        return match (true) {
            $this->size <= 20 => '1.75',
            $this->size < 40 => '1.5',
            default => '1.25',
        };
    }

    #[Override]
    public function render(): string
    {
        return <<<'BLADE'
            <svg {{ $attributes->class(['icon'])->merge($label === null ? ['aria-hidden' => 'true'] : ['role' => 'img', 'aria-label' => $label]) }} xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $strokeWidth() }}" stroke-linecap="round" stroke-linejoin="round" focusable="false">{!! \App\View\Components\Icon::drawing($name) !!}</svg>
            BLADE;
    }
}
