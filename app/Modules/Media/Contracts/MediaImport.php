<?php

declare(strict_types=1);

namespace App\Modules\Media\Contracts;

/**
 * Images brought from another system (the WordPress importer): a file the
 * importer downloaded, stored in the library like an upload. Only real
 * images within the upload limits are kept; the file's own name and the type
 * it claims are not trusted.
 */
interface MediaImport
{
    /** The new media id, or null when the file is not an image the library accepts. */
    public function image(string $path, string $name, string $locale, ?string $title = null, ?string $alt = null, ?string $caption = null, ?string $credit = null, ?int $uploadedBy = null): ?int;
}
