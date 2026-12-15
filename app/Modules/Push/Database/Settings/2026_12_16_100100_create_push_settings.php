<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Browser alerts: VAPID keys, made on first use. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('push.vapid_public', '');
        $this->migrator->addEncrypted('push.vapid_private', '');
    }
};
