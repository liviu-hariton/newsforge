<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // A newsroom that takes no tips switches the public tip page off.
        $this->migrator->add('tips.enabled', true);
    }
};
