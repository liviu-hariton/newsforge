<?php

declare(strict_types=1);

namespace App\Modules\Platform\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Where uploaded files live (PLAN › Media storage): the server's own disk, or
 * an S3-compatible bucket. Public media sits under `media/`, private files
 * under `private/`, in the private bucket when one is set. Keys are encrypted.
 */
final class StorageSettings extends Settings
{
    /** `local` or `s3` (see StorageDriver). */
    public string $driver = 'local';

    public ?string $endpoint = null;

    public string $region = 'auto';

    public ?string $bucket = null;

    /** A separate bucket for private files; empty keeps them in the main bucket. */
    public ?string $private_bucket = null;

    public ?string $key = null;

    public ?string $secret = null;

    public bool $path_style = false;

    /** The address the bucket's files are reachable at, often a CDN. */
    public ?string $public_url = null;

    /** Uploads public media with the `public-read` ACL, for services that use ACLs. */
    public bool $public_acl = false;

    public static function group(): string
    {
        return 'storage';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['key', 'secret'];
    }
}
