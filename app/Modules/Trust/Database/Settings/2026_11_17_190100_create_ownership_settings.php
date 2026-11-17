<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('ownership.registration_number');
        $this->migrator->add('ownership.tax_id');
        $this->migrator->add('ownership.registry_url');
        $this->migrator->add('ownership.reviewed_on');
    }
};
