<?php

declare(strict_types=1);

/*
| _docs/design › Open items: the build fails if the accent a newsroom sets is
| under 4.5:1 on the surface, in either theme.
*/
function tokenColour(string $scss, string $name): string
{
    preg_match('/(?<![\w-])\$'.preg_quote($name, '/').':\s*(#[0-9A-Fa-f]{6})/', $scss, $match);

    return $match[1] ?? throw new RuntimeException("Token \${$name} not found");
}

function relativeLuminance(string $hex): float
{
    $channels = array_map(static function (string $pair): float {
        $c = hexdec($pair) / 255;

        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }, str_split(ltrim($hex, '#'), 2));

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function contrast(string $a, string $b): float
{
    [$light, $dark] = [max(relativeLuminance($a), relativeLuminance($b)), min(relativeLuminance($a), relativeLuminance($b))];

    return ($light + 0.05) / ($dark + 0.05);
}

it('keeps the accent and its text readable on the surface in both themes', function (string $accent, string $surface): void {
    $scss = (string) file_get_contents(dirname(__DIR__, 2).'/resources/scss/_newsforge-tokens.scss');

    expect(contrast(tokenColour($scss, $accent), tokenColour($scss, $surface)))->toBeGreaterThanOrEqual(4.5);
})->with([
    ['nf-accent', 'nf-surface'],
    ['nf-accent', 'nf-bg'],
    ['nf-accent-dark', 'nf-surface-dark'],
    ['nf-accent-dark', 'nf-bg-dark'],
    ['nf-on-accent', 'nf-accent'],
    ['nf-on-accent-dark', 'nf-accent-dark'],
]);

it('ships the tokens exactly as the approved design system has them', function (string $copy, string $file): void {
    $root = dirname(__DIR__, 2);

    expect(file_get_contents($root.'/resources/'.$copy))->toBe(file_get_contents($root.'/_docs/design/tokens/'.$file));
})->with([
    ['scss/_newsforge-tokens.scss', '_newsforge-tokens.scss'],
    ['scss/_newsforge-editorial.scss', '_newsforge-editorial.scss'],
    ['scss/_newsforge-print.scss', '_newsforge-print.scss'],
    ['css/newsforge-tokens.css', 'newsforge-tokens.css'],
]);
