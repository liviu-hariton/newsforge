<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('membership.retry_days', '1,3,7');
        $this->migrator->add('membership.after_failures', 'cancel');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('membership.retry_days');
        $this->migrator->deleteIfExists('membership.after_failures');
    }
};
