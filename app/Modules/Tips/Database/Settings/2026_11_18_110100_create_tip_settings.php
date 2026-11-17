<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('tips.signal');
        $this->migrator->add('tips.securedrop');
        $this->migrator->add('tips.retention_days', 90);
    }
};
