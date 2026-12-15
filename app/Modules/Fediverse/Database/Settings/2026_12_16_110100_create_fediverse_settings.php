<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The fediverse: off until the newsroom switches it on; keys made on first use. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('fediverse.enabled', false);
        $this->migrator->add('fediverse.public_key', '');
        $this->migrator->addEncrypted('fediverse.private_key', '');
    }
};
