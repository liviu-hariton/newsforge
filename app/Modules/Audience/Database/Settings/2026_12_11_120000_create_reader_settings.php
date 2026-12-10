<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // A newsroom that wants no reader accounts switches them off in Settings → Readers.
        $this->migrator->add('readers.accounts', true);
    }
};
