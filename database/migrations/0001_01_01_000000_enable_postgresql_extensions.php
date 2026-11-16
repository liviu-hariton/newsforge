<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Extensions every module relies on: case-insensitive text (citext),
 * accent-insensitive search (unaccent), trigram similarity (pg_trgm) and
 * the category tree (ltree). All four are trusted extensions, so the
 * database owner can create them without superuser rights.
 */
return new class extends Migration
{
    private const array EXTENSIONS = ['citext', 'unaccent', 'pg_trgm', 'ltree'];

    public function up(): void
    {
        foreach (self::EXTENSIONS as $extension) {
            DB::statement(sprintf('CREATE EXTENSION IF NOT EXISTS %s', $extension));
        }
    }

    public function down(): void
    {
        // Extensions are shared database state; dropping them could break
        // objects outside this application, so they are left in place.
    }
};
