<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
| Settings → Search. The first values come from `newsforge.search` (the
| SEARCH_DRIVER / TYPESENSE_* variables), so an automated install can start on
| Typesense; from then on the admin screen manages them.
*/
return new class extends SettingsMigration
{
    public function up(): void
    {
        $initial = (array) config('newsforge.search.typesense', []);
        $nodes = array_values(array_filter(array_map(trim(...), explode(',', is_string($initial['nodes'] ?? null) ? $initial['nodes'] : ''))));
        $key = is_string($initial['api_key'] ?? null) && $initial['api_key'] !== '' ? $initial['api_key'] : null;
        $driver = config('newsforge.search.driver') === 'typesense' && $nodes !== [] && $key !== null ? 'typesense' : 'postgres';

        $this->migrator->add('search.driver', $driver);
        $this->migrator->add('search.nodes', $driver === 'typesense' ? $nodes : []);
        $this->migrator->addEncrypted('search.api_key', $driver === 'typesense' ? $key : null);
        $this->migrator->add('search.collection', is_string($initial['collection'] ?? null) && $initial['collection'] !== '' ? $initial['collection'] : 'newsforge_articles');
        $this->migrator->add('search.timeout', is_numeric($initial['timeout'] ?? null) ? (float) $initial['timeout'] : 2.0);
        $this->migrator->add('search.built_for');
    }
};
