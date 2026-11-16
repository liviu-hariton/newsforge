<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('storage.driver', 'local');
        $this->migrator->add('storage.endpoint');
        $this->migrator->add('storage.region', 'auto');
        $this->migrator->add('storage.bucket');
        $this->migrator->add('storage.private_bucket');
        $this->migrator->addEncrypted('storage.key');
        $this->migrator->addEncrypted('storage.secret');
        $this->migrator->add('storage.path_style', false);
        $this->migrator->add('storage.public_url');
        $this->migrator->add('storage.public_acl', false);
    }
};
