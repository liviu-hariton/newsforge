<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/*
| A form inside a form is dropped by the browser: its fields join the outer
| form, so a delete button's hidden _method=DELETE would turn the outer
| Save into a delete. Components that render a form must stay outside forms.
*/
it('never puts a form-rendering component inside a form', function (): void {
    $components = ['<x-delete-button'];
    $found = [];

    foreach ((new Finder)->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
        $source = $file->getContents();
        preg_match_all('~<form\b|</form>|'.implode('|', array_map(static fn (string $c): string => preg_quote($c, '~').'\b', $components)).'~', $source, $matches, PREG_OFFSET_CAPTURE);
        $depth = 0;

        foreach ($matches[0] as [$tag, $offset]) {
            if ($tag === '<form') {
                $depth++;
            } elseif ($tag === '</form>') {
                $depth--;
            } elseif ($depth > 0 && ! str_ends_with($file->getFilename(), 'delete-button.blade.php')) {
                $found[] = $file->getRelativePathname().':'.(substr_count(substr($source, 0, $offset), "\n") + 1);
            }
        }
    }

    expect($found)->toBe([]);
});
