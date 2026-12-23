<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Who may post is chosen per type; the fees are plans now (their migration, just before this one, read them). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('listings.reader_types', static function (mixed $types): array {
            $posting = [];

            foreach (['event', 'classified', 'job'] as $type) {
                $posting[$type] = in_array($type, (array) $types, true) ? 'accounts' : 'nobody';
            }

            return $posting;
        });
        $this->migrator->rename('listings.reader_types', 'listings.posting');

        foreach (['fees', 'featured_fees', 'featured_days'] as $key) {
            $this->migrator->deleteIfExists('listings.'.$key);
        }

        $this->migrator->add('listings.trusted_after', 0);
    }

    public function down(): void
    {
        $this->migrator->update('listings.posting', static fn (mixed $posting): array => array_keys(array_filter((array) $posting, static fn (mixed $who): bool => $who !== 'nobody')));
        $this->migrator->rename('listings.posting', 'listings.reader_types');
        $this->migrator->add('listings.fees', ['event' => 0, 'classified' => 0, 'job' => 0]);
        $this->migrator->add('listings.featured_fees', ['event' => 0, 'classified' => 0, 'job' => 0]);
        $this->migrator->add('listings.featured_days', 7);
        $this->migrator->deleteIfExists('listings.trusted_after');
    }
};
