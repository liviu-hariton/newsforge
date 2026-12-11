<?php

declare(strict_types=1);

/*
| No fonts, icons or scripts from third-party servers (DESIGN.md §13, GDPR):
| everything a page loads is built from this repository. Plain links to other
| sites (a map, the Newsforge website) load nothing and are allowed.
*/
/*
| The only files allowed to name a third-party server, each with the reason.
| Anything here must load only after the reader's consent.
*/
const THIRD_PARTY_ALLOWED = [
    // Google Ad Manager's tag: rendered only when the reader agreed to advertising (Ads\Support\AdPicker).
    'resources/views/ads/gam.blade.php',
];

it('loads nothing from third-party servers', function (string $directory): void {
    $root = dirname(__DIR__, 2).'/';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.$directory, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if (in_array(str_replace($root, '', (string) $file), THIRD_PARTY_ALLOWED, true)) {
            continue;
        }

        $source = (string) file_get_contents((string) $file);

        expect($source)->not->toMatch('~\bsrc=["\']https?://~')
            ->not->toMatch('~<link\b[^>]*\bhref=["\']https?://~')
            ->not->toMatch('~url\(["\']?https?://~')
            ->not->toContain('fonts.googleapis.com')
            ->not->toContain('fonts.bunny.net');
    }
})->with(['resources/scss', 'resources/js', 'resources/views']);

arch('CSV exports go through App\Support\Csv, which neutralises formulas')
    ->expect('App\Modules')
    ->not->toUse('fputcsv');

it('never puts x-show on an element with a Bootstrap display utility', function (): void {
    // d-flex, d-block and the rest are !important, so they beat the display: none
    // that Alpine's x-show sets inline: the element would never hide.
    $root = dirname(__DIR__, 2).'/resources/views';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    $offenders = [];

    foreach ($files as $file) {
        preg_match_all('~<[a-z][^<>]*?>~s', (string) file_get_contents((string) $file), $tags);

        foreach ($tags[0] as $tag) {
            if (str_contains($tag, 'x-show=') && preg_match('~\bclass="[^"]*\bd-(?:none|inline|inline-block|block|grid|inline-grid|table|table-row|table-cell|flex|inline-flex)\b~', $tag) === 1) {
                $offenders[] = str_replace($root.'/', '', (string) $file).': '.preg_replace('~\s+~', ' ', $tag);
            }
        }
    }

    expect($offenders)->toBe([]);
});
