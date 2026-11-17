<?php

declare(strict_types=1);

namespace App\Modules\Search\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Settings → Search (PLAN › Search): PostgreSQL alone, or a Typesense cluster
 * with PostgreSQL kept in step as the fallback. The API key is encrypted.
 * Typesense answers only once its index has been built for the current
 * connection (`built_for`); until then PostgreSQL does.
 */
final class SearchSettings extends Settings
{
    /** `postgres` or `typesense` (see SearchDriver). */
    public string $driver = 'postgres';

    /** @var list<string> node URLs: one for a single server, three for a cluster */
    public array $nodes = [];

    public ?string $api_key = null;

    /** The alias searches go through; each install sharing a cluster needs its own. */
    public string $collection = 'newsforge_articles';

    /** Seconds before a slow node is given up on and PostgreSQL answers. */
    public float $timeout = 2.0;

    /** The connection (TypesenseConnection::fingerprint) the Typesense index was last built for. */
    public ?string $built_for = null;

    public static function group(): string
    {
        return 'search';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['api_key'];
    }
}
