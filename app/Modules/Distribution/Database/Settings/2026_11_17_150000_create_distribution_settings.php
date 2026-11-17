<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('distribution.search_bots', true);
        $this->migrator->add('distribution.training_bots', false);
        $this->migrator->add('distribution.tdm_policy_url');
        $this->migrator->add('distribution.indexnow', true);
        $this->migrator->add('distribution.indexnow_key', bin2hex(random_bytes(16)));
        $this->migrator->add('distribution.preferred_sources', true);
    }
};
