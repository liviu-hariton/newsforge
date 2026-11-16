<?php

declare(strict_types=1);

/*
| No fonts, icons or scripts from third-party servers (DESIGN.md §13, GDPR):
| everything a page loads is built from this repository. Plain links to other
| sites (a map, the Newsforge website) load nothing and are allowed.
*/
it('loads nothing from third-party servers', function (string $directory): void {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/'.$directory, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $source = (string) file_get_contents((string) $file);

        expect($source)->not->toMatch('~\bsrc=["\']https?://~')
            ->not->toMatch('~<link\b[^>]*\bhref=["\']https?://~')
            ->not->toMatch('~url\(["\']?https?://~')
            ->not->toContain('fonts.googleapis.com')
            ->not->toContain('fonts.bunny.net');
    }
})->with(['resources/scss', 'resources/js', 'resources/views']);
