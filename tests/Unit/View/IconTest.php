<?php

declare(strict_types=1);

use App\View\Components\Icon;
use Tests\TestCase;

uses(TestCase::class);

it('renders a decorative icon inline', function (): void {
    $html = Blade::render('<x-icon name="truck" />');

    expect($html)->toStartWith('<svg')
        ->and($html)->toContain('class="icon"')
        ->and($html)->toContain('aria-hidden="true"')
        ->and($html)->toContain('stroke-width="1.75"')
        ->and($html)->toContain('<path');
});

it('names an icon that carries meaning', function (): void {
    expect(Blade::render('<x-icon name="nf-embargo" :size="24" label="Embargo" />'))
        ->toContain('role="img" aria-label="Embargo"')
        ->toContain('stroke-width="1.5"');
});

it('thins the stroke as icons get smaller', function (int $size, string $stroke): void {
    expect(new Icon('x', $size)->strokeWidth())->toBe($stroke);
})->with([[16, '1.75'], [20, '1.75'], [24, '1.5'], [32, '1.5'], [48, '1.25']]);

it('refuses icons that were not synced', function (string $name): void {
    Icon::drawing($name);
})->with(['no-such-icon', '../../.env', 'Truck'])->throws(InvalidArgumentException::class);

it('has a drawing for every icon in the manifest', function (): void {
    /** @var array<string, mixed> $manifest */
    $manifest = json_decode((string) file_get_contents(resource_path('icons/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

    foreach (['tabler', 'nf'] as $set) {
        expect($manifest[$set])->toBeArray()->not->toBeEmpty();

        foreach ((array) $manifest[$set] as $name) {
            expect(Icon::drawing((string) $name))->toStartWith('<')->not->toContain('metadata');
        }
    }
});
