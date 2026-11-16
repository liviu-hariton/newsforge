<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $locale = config('app.locale');
        $default = is_string($locale) && in_array($locale, ['ro', 'en'], true) ? $locale : 'ro';
        $name = config('app.name');

        $this->migrator->add('editions.default_locale', $default);
        $this->migrator->add('editions.locales', [$default]);

        $this->migrator->add('newsroom.name', is_string($name) ? $name : 'Newsforge');
        $this->migrator->add('newsroom.tagline');
        $this->migrator->add('newsroom.legal_name');
        $this->migrator->add('newsroom.email');
        $this->migrator->add('newsroom.phone');
        $this->migrator->add('newsroom.address');
        $this->migrator->add('newsroom.founding_year');
        $this->migrator->add('newsroom.logo_path');
        $this->migrator->add('newsroom.profiles', []);
        $this->migrator->add('newsroom.show_powered_by', true);
    }
};
