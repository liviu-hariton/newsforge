<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('paywall.gift_links_per_month', 10);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('paywall.gift_links_per_month');
    }
};
