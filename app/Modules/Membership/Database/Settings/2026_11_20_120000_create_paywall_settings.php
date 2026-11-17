<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('paywall.meter_limit', 0);
        $this->migrator->add('paywall.registration_after', 0);
        $this->migrator->add('paywall.teaser_blocks', 3);
        $this->migrator->add('paywall.free_category_ids', []);
        $this->migrator->add('paywall.access_group_ids', []);
    }

    public function down(): void
    {
        foreach (['meter_limit', 'registration_after', 'teaser_blocks', 'free_category_ids', 'access_group_ids'] as $key) {
            $this->migrator->deleteIfExists('paywall.'.$key);
        }
    }
};
