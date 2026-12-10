<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The tagline becomes one per edition; the one already written belongs to the main edition. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $payload = DB::table('settings')->where('group', 'editions')->where('name', 'default_locale')->value('payload');
        $decoded = is_string($payload) ? json_decode($payload, true) : null;
        $main = is_string($decoded) && $decoded !== '' ? $decoded : 'ro';

        $this->migrator->update('newsroom.tagline', static function (mixed $tagline) use ($main): array {
            if (is_array($tagline)) {
                return $tagline;
            }

            return is_string($tagline) && trim($tagline) !== '' ? [$main => $tagline] : [];
        });
    }
};
