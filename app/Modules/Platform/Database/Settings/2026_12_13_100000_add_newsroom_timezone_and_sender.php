<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Null keeps what the server's .env says (APP_TIMEZONE, MAIL_FROM_*), as installs before 1.0 do.
        $this->migrator->add('newsroom.timezone');
        $this->migrator->add('newsroom.mail_from_address');
        $this->migrator->add('newsroom.mail_from_name');
    }
};
