<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('listings.types', ['event', 'classified', 'job']);
        $this->migrator->add('listings.reader_types', ['event', 'classified', 'job']);
        $this->migrator->add('listings.fees', ['event' => 0, 'classified' => 0, 'job' => 0]);
        $this->migrator->add('listings.featured_fees', ['event' => 0, 'classified' => 0, 'job' => 0]);
        $this->migrator->add('listings.featured_days', 7);
        $this->migrator->add('listings.durations', ['classified' => 30, 'job' => 30]);
        $this->migrator->add('listings.max_photos', 6);
        $this->migrator->add('listings.remind_days', 3);
    }

    public function down(): void
    {
        foreach (['types', 'reader_types', 'fees', 'featured_fees', 'featured_days', 'durations', 'max_photos', 'remind_days'] as $key) {
            $this->migrator->deleteIfExists('listings.'.$key);
        }
    }
};
